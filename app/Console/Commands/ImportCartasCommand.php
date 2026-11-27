<?php

namespace App\Console\Commands;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\Juncao;
use App\Support\AdministradoraNormalizer;
use App\Support\CategoriaMapper;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Imports cartas from the client's spreadsheet format (seen in
 * contempladas-hub-integracao.xlsx): one sheet per "family" of cartas, a
 * header row with ID / Código / CATEGORIA / CRÉDITO / ENTRADA / PRAZO /
 * PARCELAS / ADMINISTRADORA / VENC., values sometimes raw numbers and
 * sometimes "R$ 1.234,56" strings, and a VENC. column that is sometimes a
 * real date and sometimes the placeholder text "Pesquisar".
 *
 * IMPORTANT: in the real sample file, "Código" is NOT a unique id — the same
 * código repeats dozens of times with completely different crédito/entrada
 * values (e.g. "C23l" appears 101 times, from R$448.900 to R$1.138.200), and
 * it is always identical to the "ID" column. There is no column in the
 * source file that uniquely identifies one carta, so matching a row to an
 * existing carta to "update" it is not possible.
 *
 * The client confirmed the intended workflow instead: the file is a full
 * snapshot of the open inventory, replaced in full every Monday (rotatividade
 * is too fast to reconcile row by row). So every run of this command first
 * wipes every carta/junção that is still "disponivel" (not reservada/vendida
 * — those are already committed to a corretor/cliente and must not
 * disappear mid-negotiation just because the sheet changed) and then inserts
 * the file's rows as the new available catalog, tagged with an
 * import_batch_id for traceability.
 */
#[Signature('cartas:import {caminho} {--dry-run : Mostra o resumo sem gravar nada no banco}')]
#[Description('Importa cartas a partir de uma planilha (carga inicial / bulk update)')]
class ImportCartasCommand extends Command
{
    private string $batchId;

    private int $criadas = 0;

    private int $semCodigo = 0;

    private int $precisaRevisao = 0;

    private int $cartasRemovidas = 0;

    private int $juncoesRemovidas = 0;

    public function handle(): int
    {
        $caminho = $this->argument('caminho');
        $dryRun = (bool) $this->option('dry-run');

        if (! is_file($caminho)) {
            $this->error("Arquivo não encontrado: {$caminho}");

            return self::FAILURE;
        }

        $spreadsheet = IOFactory::load($caminho);
        $this->batchId = (string) Str::uuid();

        DB::beginTransaction();

        // Carga semanal completa: some o estoque ainda "disponivel" antes de
        // inserir o arquivo novo. Cartas/junções já reservadas ou vendidas
        // ficam intactas.
        $this->juncoesRemovidas = Juncao::query()->where('status', 'disponivel')->delete();
        $this->cartasRemovidas = Carta::query()->where('status', 'disponivel')->delete();

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $this->importarAba($sheet);
        }

        if ($dryRun) {
            DB::rollBack();
            $this->warn('--dry-run: nada foi salvo.');
        } else {
            DB::commit();
        }

        $this->resumo();

        return self::SUCCESS;
    }

    private function importarAba(Worksheet $sheet): void
    {
        $headerRow = $this->localizarLinhaDeCabecalho($sheet);

        if ($headerRow === null) {
            $this->warn("Aba \"{$sheet->getTitle()}\" ignorada: cabeçalho esperado não encontrado.");

            return;
        }

        $colunas = $this->mapearColunas($sheet, $headerRow);
        $highestRow = $sheet->getHighestDataRow();

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $this->importarLinha($sheet, $row, $colunas);
        }
    }

    /**
     * The sample file has a blank first row before the real header, so we
     * scan for the row that actually contains ADMINISTRADORA instead of
     * assuming row 1 or row 2.
     */
    private function localizarLinhaDeCabecalho(Worksheet $sheet): ?int
    {
        for ($row = 1; $row <= min(5, $sheet->getHighestRow()); $row++) {
            foreach ($sheet->getRowIterator($row, $row) as $iteratedRow) {
                foreach ($iteratedRow->getCellIterator() as $cell) {
                    if ($this->normalizarCabecalho((string) $cell->getValue()) === 'ADMINISTRADORA') {
                        return $row;
                    }
                }
            }
        }

        return null;
    }

    /** @return array<string, string> nome normalizado de coluna => letra da coluna */
    private function mapearColunas(Worksheet $sheet, int $headerRow): array
    {
        $colunas = [];
        $highestColumn = $sheet->getHighestColumn();

        foreach ($sheet->getRowIterator($headerRow, $headerRow) as $iteratedRow) {
            foreach ($iteratedRow->getCellIterator('A', $highestColumn) as $cell) {
                $nome = $this->normalizarCabecalho((string) $cell->getValue());
                if ($nome !== '') {
                    $colunas[$nome] = $cell->getColumn();
                }
            }
        }

        return $colunas;
    }

    private function normalizarCabecalho(string $valor): string
    {
        $valor = trim(mb_strtoupper($valor));
        $valor = strtr($valor, [
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A',
            'É' => 'E', 'Ê' => 'E',
            'Í' => 'I',
            'Ó' => 'O', 'Õ' => 'O', 'Ô' => 'O',
            'Ú' => 'U',
            'Ç' => 'C',
        ]);

        return rtrim($valor, '.');
    }

    private function importarLinha(Worksheet $sheet, int $row, array $colunas): void
    {
        $get = fn (string $nome) => isset($colunas[$nome])
            ? $sheet->getCell("{$colunas[$nome]}{$row}")->getValue()
            : null;

        $codigo = trim((string) ($get('CODIGO') ?? $get('ID') ?? ''));
        if ($codigo === '') {
            $this->semCodigo++;

            return;
        }

        $categoriaBruta = trim((string) ($get('CATEGORIA') ?? ''));
        $administradoraRaw = trim((string) ($get('ADMINISTRADORA') ?? ''));

        if ($administradoraRaw === '') {
            $this->semCodigo++; // no usable row without an administradora either

            return;
        }

        $nomeAdministradora = AdministradoraNormalizer::canonicalName($administradoraRaw);
        $administradora = Administradora::query()->firstOrCreate(
            ['nome' => $nomeAdministradora],
            ['slug' => Str::slug($nomeAdministradora)]
        );

        $categoriaNome = CategoriaMapper::categoriaNome($categoriaBruta);
        $categoria = $categoriaNome ? Categoria::query()->where('nome', $categoriaNome)->first() : null;
        $precisaRevisao = $categoria === null;
        if ($precisaRevisao) {
            $this->precisaRevisao++;
        }

        $dados = [
            'categoria_id' => $categoria?->id,
            'categoria_bruta' => $categoriaBruta,
            'precisa_revisao' => $precisaRevisao,
            'administradora_id' => $administradora->id,
            'credito' => $this->parseMoeda($get('CREDITO')),
            'entrada' => $this->parseMoeda($get('ENTRADA')),
            'prazo_meses' => $this->parseInteiro($get('PRAZO')),
            'valor_parcela' => $this->parseMoeda($get('PARCELAS')),
            'data_atualizacao' => $this->parseData($sheet, $colunas, $row, 'VENC'),
            'origem_importacao' => $sheet->getTitle(),
            'import_batch_id' => $this->batchId,
            'codigo' => $codigo,
        ];

        Carta::query()->create($dados);
        $this->criadas++;
    }

    private function parseMoeda(mixed $valor): ?float
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_int($valor) || is_float($valor)) {
            return (float) $valor;
        }

        $texto = trim((string) $valor);
        $texto = str_ireplace('R$', '', $texto);
        $texto = trim($texto);
        $texto = str_replace('.', '', $texto); // pt-BR thousands separator
        $texto = str_replace(',', '.', $texto); // pt-BR decimal separator

        return is_numeric($texto) ? (float) $texto : null;
    }

    private function parseInteiro(mixed $valor): ?int
    {
        $moeda = $this->parseMoeda($valor);

        return $moeda === null ? null : (int) round($moeda);
    }

    private function parseData(Worksheet $sheet, array $colunas, int $row, string $coluna): ?string
    {
        if (! isset($colunas[$coluna])) {
            return null;
        }

        $cell = $sheet->getCell("{$colunas[$coluna]}{$row}");
        $valor = $cell->getValue();

        if (is_numeric($valor)) {
            try {
                return ExcelDate::excelToDateTimeObject($valor)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d');
        }

        // Non-date placeholders like "Pesquisar" fall through to null on purpose.
        return null;
    }

    private function resumo(): void
    {
        $this->newLine();
        $this->info("Cartas removidas (estoque disponível substituído): {$this->cartasRemovidas}");
        $this->info("Junções removidas (estoque disponível substituído): {$this->juncoesRemovidas}");
        $this->info("Cartas criadas: {$this->criadas} (lote {$this->batchId})");
        $this->line("Linhas sem código/administradora (ignoradas): {$this->semCodigo}");
        $this->line("Cartas marcadas para revisão de categoria (categoria não reconhecida): {$this->precisaRevisao}");
    }
}
