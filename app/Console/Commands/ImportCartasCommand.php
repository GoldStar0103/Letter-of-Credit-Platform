<?php

namespace App\Console\Commands;

use App\Models\Administradora;
use App\Models\Carta;
use App\Models\Categoria;
use App\Models\Juncao;
use App\Models\User;
use App\Notifications\NovaCartaNaCategoriaFavorita;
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
 * A "Saldo Devedor" column is optional (client confirmed 2026-11-30 it can
 * start being included going forward): older files without it just leave
 * saldo_devedor null on the imported cartas, same as any other missing
 * column — mapearColunas() matches by header name, not position, so it
 * works wherever the column ends up in the sheet.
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
 *
 * A row missing código, administradora, crédito or entrada is skipped and
 * counted (not inserted) rather than attempted — crédito/entrada are NOT
 * NULL on cartas, so inserting one with either blank would throw a DB error
 * and, uncaught, blow up the whole run. Any other unexpected failure is
 * caught too: the transaction is rolled back and the command fails cleanly
 * instead of leaving a dangling transaction.
 */
#[Signature('cartas:import {caminho} {--dry-run : Mostra o resumo sem gravar nada no banco}')]
#[Description('Importa cartas a partir de uma planilha (carga inicial / bulk update)')]
class ImportCartasCommand extends Command
{
    private string $batchId;

    private int $criadas = 0;

    private int $semCodigo = 0;

    private int $semValorMonetario = 0;

    private int $precisaRevisao = 0;

    private int $cartasRemovidas = 0;

    private int $juncoesRemovidas = 0;

    /** @var array<int, int> categoria_id => quantidade de cartas criadas nessa categoria neste lote, pra avisar os corretores interessados */
    private array $criadasPorCategoria = [];

    /** @var array<string, Categoria> nome => categoria, carregado uma vez para não consultar o banco linha a linha */
    private array $categorias = [];

    /** @var array<string, Administradora> nome canônico => administradora, carregado uma vez e completado com as novas que forem aparecendo */
    private array $administradoras = [];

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
        $this->categorias = Categoria::query()->get()->keyBy('nome')->all();
        $this->administradoras = Administradora::query()->get()->keyBy('nome')->all();

        DB::beginTransaction();

        try {
            // Carga semanal completa: some o estoque ainda "disponivel" antes de
            // inserir o arquivo novo. Cartas/junções já reservadas ou vendidas
            // ficam intactas.
            $this->juncoesRemovidas = Juncao::query()->where('status', 'disponivel')->delete();
            $this->cartasRemovidas = Carta::query()->where('status', 'disponivel')->delete();

            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $this->importarAba($sheet);
            }
        } catch (\Throwable $e) {
            // Sem isso, uma falha inesperada (ex: dado que a planilha não
            // devia deixar passar) propagaria com a transação ainda aberta,
            // em vez de desfazer a carga e avisar o admin com uma mensagem
            // que faz sentido pra quem não é dev.
            DB::rollBack();
            $this->error("Falha ao importar: {$e->getMessage()}");

            return self::FAILURE;
        }

        if ($dryRun) {
            DB::rollBack();
            $this->warn('--dry-run: nada foi salvo.');
        } else {
            DB::commit();
            $this->notificarCorretoresInteressados();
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
                if ($nome === '') {
                    continue;
                }

                $colunas[$nome] = $cell->getColumn();

                // Cabeçalho composto (visto no arquivo real do cliente: "ID /
                // Código" numa célula só) também vale pelos pedaços — sem
                // isso, "ID / CODIGO" não bate nem com "ID" nem com "CODIGO"
                // e a linha inteira é descartada como "sem código". ??= para
                // não sobrescrever uma coluna que já bateu em cheio.
                foreach (preg_split('/[^A-Z0-9]+/', $nome, -1, PREG_SPLIT_NO_EMPTY) as $pedaco) {
                    $colunas[$pedaco] ??= $cell->getColumn();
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
            ? $this->valorCelula($sheet, $colunas[$nome], $row)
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

        $credito = $this->parseMoeda($get('CREDITO'));
        $entrada = $this->parseMoeda($get('ENTRADA'));

        // credito/entrada são NOT NULL em cartas (ver migration): sem um dos
        // dois a linha não é importável. Ignorar e contar aqui evita que o
        // insert mais abaixo derrube a importação inteira com um erro de
        // banco por uma única linha com a célula vazia.
        if ($credito === null || $entrada === null) {
            $this->semValorMonetario++;

            return;
        }

        $nomeAdministradora = AdministradoraNormalizer::canonicalName($administradoraRaw);
        // firstOrCreate pelo slug (não create direto): nomes desconhecidos não
        // são normalizados por caixa (ver AdministradoraNormalizer), então a
        // mesma administradora nova escrita com caixas diferentes em linhas
        // diferentes geraria o mesmo slug e quebraria a importação inteira na
        // constraint unique de administradoras.slug.
        $administradora = $this->administradoras[$nomeAdministradora] ??= Administradora::query()->firstOrCreate(
            ['slug' => Str::slug($nomeAdministradora)],
            ['nome' => $nomeAdministradora]
        );

        $categoriaNome = CategoriaMapper::categoriaNome($categoriaBruta);
        $categoria = $categoriaNome !== null ? ($this->categorias[$categoriaNome] ?? null) : null;
        $precisaRevisao = $categoria === null;
        if ($precisaRevisao) {
            $this->precisaRevisao++;
        } else {
            $this->criadasPorCategoria[$categoria->id] = ($this->criadasPorCategoria[$categoria->id] ?? 0) + 1;
        }

        $dados = [
            'categoria_id' => $categoria?->id,
            'categoria_bruta' => $categoriaBruta,
            'precisa_revisao' => $precisaRevisao,
            'administradora_id' => $administradora->id,
            'credito' => $credito,
            'entrada' => $entrada,
            'saldo_devedor' => $this->parseMoeda($get('SALDO DEVEDOR')),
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

    /**
     * getValue() devolve a fórmula crua ("=G2*H2") em vez do número quando a
     * célula é uma fórmula — visto na coluna Saldo Devedor do arquivo real
     * do cliente. getCalculatedValue() resolve, calculando o resultado; se o
     * cálculo falhar (fórmula quebrada na planilha), cai pro valor cru em
     * vez de derrubar a linha inteira por causa de uma célula.
     */
    private function valorCelula(Worksheet $sheet, string $coluna, int $row): mixed
    {
        $cell = $sheet->getCell("{$coluna}{$row}");

        try {
            $valor = $cell->getCalculatedValue();
        } catch (\Throwable) {
            return $cell->getValue();
        }

        // Uma fórmula de matriz legada (Ctrl+Shift+Enter) cobrindo várias
        // células devolve a matriz inteira em vez do valor desta célula —
        // visto na coluna de código de algumas linhas do arquivo real do
        // cliente. Não dá pra saber com segurança qual item da matriz é
        // "esta" linha, então trata como célula sem valor (a linha é
        // ignorada e contada, como qualquer outro dado ausente) em vez de
        // arriscar associar o código errado a uma carta — ou derrubar a
        // importação com "Array to string conversion".
        return is_array($valor) ? null : $valor;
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

        $valor = $this->valorCelula($sheet, $colunas[$coluna], $row);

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

    /**
     * Avisa cada corretor cuja categoria_interesse_id bateu com uma
     * categoria que recebeu cartas novas neste lote. Roda depois do
     * commit, nunca em --dry-run.
     */
    private function notificarCorretoresInteressados(): void
    {
        foreach ($this->criadasPorCategoria as $categoriaId => $quantidade) {
            $categoria = Categoria::query()->find($categoriaId);
            if ($categoria === null) {
                continue;
            }

            User::query()
                ->where('categoria_interesse_id', $categoriaId)
                ->get()
                ->each(fn (User $corretor) => $corretor->notify(new NovaCartaNaCategoriaFavorita($categoria, $quantidade)));
        }
    }

    private function resumo(): void
    {
        $this->newLine();
        $this->info("Cartas removidas (estoque disponível substituído): {$this->cartasRemovidas}");
        $this->info("Junções removidas (estoque disponível substituído): {$this->juncoesRemovidas}");
        $this->info("Cartas criadas: {$this->criadas} (lote {$this->batchId})");
        $this->line("Linhas sem código/administradora (ignoradas): {$this->semCodigo}");
        $this->line("Linhas sem crédito/entrada válidos (ignoradas): {$this->semValorMonetario}");
        $this->line("Cartas marcadas para revisão de categoria (categoria não reconhecida): {$this->precisaRevisao}");
    }
}
