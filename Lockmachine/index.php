<?php
/**
 * LockMachine Dashboard - index.php
 * Sistema de Segurança Industrial - NR-12
 * Projeto TCC | LinkWave
 *
 * Arquivo único contendo: lógica PHP (simulação IoT) + HTML + JS
 */

/* ============================================================
   BANCO DE DADOS SIMULADO (Mock)
   ============================================================ */

// UIDs RFID válidos (operadores treinados)
$uids_validos = [
    'A1B2C3D4' => ['nome' => 'Carlos Silva',    'cargo' => 'Operador Sênior',  'treinamento' => 'NR-12 Avançado'],
    'F5E6D7C8' => ['nome' => 'Ana Rodrigues',   'cargo' => 'Técnica CNC',       'treinamento' => 'NR-12 + NR-10'],
    '9A8B7C6D' => ['nome' => 'João Fernandes',  'cargo' => 'Mecânico Industrial','treinamento' => 'NR-12 Básico'],
];

// Máquinas disponíveis
$maquinas = [
    'torno_cnc'           => 'Torno CNC #01',
    'prensa_hidraulica'   => 'Prensa Hidráulica #02',
    'furadeira_bancada'   => 'Furadeira de Bancada #03',
    'retificadora'        => 'Retificadora Plana #04',
    'fresadora'           => 'Fresadora Universal #05',
];

/* ============================================================
   LOG DE ACESSOS SIMULADO (últimos registros estáticos)
   ============================================================ */
$log_acessos = [
    ['data' => '2025-06-12 14:32:08', 'maquina' => 'Torno CNC #01',          'uid' => 'A1B2C3D4', 'status' => 'aprovado', 'operador' => 'Carlos Silva'],
    ['data' => '2025-06-12 13:55:41', 'maquina' => 'Prensa Hidráulica #02',  'uid' => 'XX99YY88', 'status' => 'bloqueado','operador' => 'Desconhecido'],
    ['data' => '2025-06-12 12:10:30', 'maquina' => 'Furadeira de Bancada #03','uid' => 'F5E6D7C8', 'status' => 'aprovado', 'operador' => 'Ana Rodrigues'],
    ['data' => '2025-06-12 11:48:19', 'maquina' => 'Retificadora Plana #04', 'uid' => '9A8B7C6D', 'status' => 'aprovado', 'operador' => 'João Fernandes'],
    ['data' => '2025-06-12 10:22:55', 'maquina' => 'Torno CNC #01',          'uid' => 'ZZ11AA22', 'status' => 'bloqueado','operador' => 'Desconhecido'],
    ['data' => '2025-06-12 09:15:07', 'maquina' => 'Fresadora Universal #05','uid' => 'A1B2C3D4', 'status' => 'aprovado', 'operador' => 'Carlos Silva'],
    ['data' => '2025-06-11 17:50:33', 'maquina' => 'Prensa Hidráulica #02',  'uid' => 'F5E6D7C8', 'status' => 'aprovado', 'operador' => 'Ana Rodrigues'],
    ['data' => '2025-06-11 16:08:44', 'maquina' => 'Furadeira de Bancada #03','uid' => 'BB33CC44', 'status' => 'bloqueado','operador' => 'Desconhecido'],
];

/* ============================================================
   PROCESSAMENTO DO FORMULÁRIO RFID (POST)
   ============================================================ */
$resultado_simulacao = null; // Null = nenhuma simulação ainda

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simular'])) {

    // Sanitiza e normaliza o UID (sem espaços, maiúsculas)
    $uid_digitado = strtoupper(trim($_POST['uid_rfid'] ?? ''));
    $maquina_selecionada = $_POST['maquina'] ?? '';
    $acao_selecionada = $_POST['acao'] ?? '';

    // Validações básicas
    if (empty($uid_digitado) || empty($maquina_selecionada) || empty($acao_selecionada)) {
        $resultado_simulacao = [
            'tipo'    => 'erro',
            'titulo'  => 'Dados incompletos',
            'detalhe' => 'Preencha todos os campos antes de simular.',
        ];
    } elseif (array_key_exists($uid_digitado, $uids_validos)) {
        // UID válido — ACESSO LIBERADO
        $operador = $uids_validos[$uid_digitado];
        $nome_maquina = $maquinas[$maquina_selecionada] ?? $maquina_selecionada;
        $acao_label   = $acao_selecionada === 'ligar' ? 'LIGAR' : 'DESLIGAR';

        $resultado_simulacao = [
            'tipo'     => 'sucesso',
            'titulo'   => '✔ Acesso Liberado — NR-12 em conformidade',
            'detalhe'  => "Operador: <strong>{$operador['nome']}</strong> | Cargo: {$operador['cargo']} | Treinamento: {$operador['treinamento']}<br>
                           Ação: <strong>{$acao_label}</strong> a máquina <strong>{$nome_maquina}</strong> | UID: <code>{$uid_digitado}</code>",
            'uid'      => $uid_digitado,
            'maquina'  => $nome_maquina,
            'operador' => $operador['nome'],
        ];

        // Adiciona ao topo do log (sessão)
        array_unshift($log_acessos, [
            'data'     => date('Y-m-d H:i:s'),
            'maquina'  => $nome_maquina,
            'uid'      => $uid_digitado,
            'status'   => 'aprovado',
            'operador' => $operador['nome'],
        ]);

    } else {
        // UID inválido — ACESSO NEGADO
        $nome_maquina = $maquinas[$maquina_selecionada] ?? $maquina_selecionada;

        $resultado_simulacao = [
            'tipo'    => 'erro',
            'titulo'  => '✘ Acesso Negado — Operador sem treinamento registrado',
            'detalhe' => "UID <code>{$uid_digitado}</code> não encontrado na base de operadores certificados NR-12.<br>
                          Máquina <strong>{$nome_maquina}</strong> permanece bloqueada. Contate o responsável de segurança.",
        ];

        // Adiciona ao topo do log como bloqueado
        array_unshift($log_acessos, [
            'data'     => date('Y-m-d H:i:s'),
            'maquina'  => $nome_maquina,
            'uid'      => $uid_digitado,
            'status'   => 'bloqueado',
            'operador' => 'Desconhecido',
        ]);
    }
}

// Limita log a 10 entradas para exibição
$log_exibicao = array_slice($log_acessos, 0, 10);

?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LockMachine — Dashboard de Segurança Industrial</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">

    <!-- Chart.js via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

    <!-- CSS Local -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🔒</div>
        <div class="logo-text">
            <span class="brand">LockMachine</span>
            <span class="tagline">by LinkWave</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Principal</div>
        <a class="nav-item active" href="#">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        <a class="nav-item" href="#">
            <span class="nav-icon">📡</span>
            <span>Simulador RFID</span>
        </a>
        <a class="nav-item" href="#">
            <span class="nav-icon">🗒️</span>
            <span>Log de Acessos</span>
        </a>

        <div class="nav-section-title">Gestão</div>
        <a class="nav-item" href="#">
            <span class="nav-icon">👷</span>
            <span>Operadores</span>
        </a>
        <a class="nav-item" href="#">
            <span class="nav-icon">⚙️</span>
            <span>Máquinas</span>
        </a>
        <a class="nav-item" href="#">
            <span class="nav-icon">🔐</span>
            <span>UIDs Cadastrados</span>
        </a>

        <div class="nav-section-title">Sistema</div>
        <a class="nav-item" href="#">
            <span class="nav-icon">📋</span>
            <span>Relatórios NR-12</span>
        </a>
        <a class="nav-item" href="#">
            <span class="nav-icon">⚠️</span>
            <span>Alertas</span>
        </a>
        <a class="nav-item" href="#">
            <span class="nav-icon">🛠️</span>
            <span>Configurações</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        LockMachine v1.0.0<br>TCC — Engenharia de Software
    </div>
</aside>

<!-- ============================================================
     CONTEÚDO PRINCIPAL
     ============================================================ -->
<main class="main-content">

    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <h1>🏭 Painel de Controle</h1>
            </div>
        </div>
        <div class="topbar-right">
            <div class="status-badge">
                <span class="dot"></span>
                Sistema Online
            </div>
            <button class="btn-icon theme-toggle" onclick="alternarTema()" title="Alternar Tema">
                🌙
            </button>
            <button class="btn-icon" title="Notificações">🔔</button>
            <button class="btn-icon" title="Configurações">⚙️</button>
        </div>
    </header>

    <!-- Área de Conteúdo -->
    <div class="content-area">

        <!-- Cabeçalho da página -->
        <div class="page-header">
            <h2>Dashboard de Segurança Industrial</h2>
            <p>Monitoramento em tempo real — Conformidade NR-12 | <?= date('d/m/Y H:i') ?></p>
        </div>

        <!-- ============================================================
             KPI CARDS
             ============================================================ -->
        <div class="kpi-grid">
            <div class="kpi-card azul">
                <div class="kpi-top">
                    <span class="kpi-label">Máquinas Ativas</span>
                    <div class="kpi-icon">🏗️</div>
                </div>
                <div class="kpi-value">3</div>
                <div class="kpi-delta">↑ +1 desde ontem</div>
            </div>

            <div class="kpi-card laranja">
                <div class="kpi-top">
                    <span class="kpi-label">Acessos Hoje</span>
                    <div class="kpi-icon">🔑</div>
                </div>
                <div class="kpi-value">18</div>
                <div class="kpi-delta">↑ +4 vs ontem</div>
            </div>

            <div class="kpi-card vermelho">
                <div class="kpi-top">
                    <span class="kpi-label">Bloqueios Hoje</span>
                    <div class="kpi-icon">🚫</div>
                </div>
                <div class="kpi-value">5</div>
                <div class="kpi-delta negativo">↑ +2 vs ontem</div>
            </div>

            <div class="kpi-card verde">
                <div class="kpi-top">
                    <span class="kpi-label">Taxa Conformidade</span>
                    <div class="kpi-icon">✅</div>
                </div>
                <div class="kpi-value">72%</div>
                <div class="kpi-delta">↑ Meta: 95%</div>
            </div>

            <div class="kpi-card azul">
                <div class="kpi-top">
                    <span class="kpi-label">Operadores Cert.</span>
                    <div class="kpi-icon">👷</div>
                </div>
                <div class="kpi-value">3</div>
                <div class="kpi-delta">NR-12 em dia</div>
            </div>
        </div>

        <!-- ============================================================
             SIMULADOR RFID
             ============================================================ -->
        <div class="section-title">📡 Simulador de Leitura RFID</div>

        <div class="card simulator-card">
            <div class="card-header">
                <div>
                    <div class="card-title"><span class="icon">🔐</span> Simular Passagem de Cartão RFID</div>
                    <div class="card-subtitle">Simula a leitura de um cartão RFID no leitor físico do ESP32 conectado à máquina</div>
                </div>
            </div>
            <div class="card-body">
                <!-- Formulário de Simulação -->
                <form method="POST" action="#simulador">
                    <div class="simulator-grid">
                        <!-- Campo UID -->
                        <div class="form-group">
                            <label class="form-label" for="uid_rfid">🏷️ UID do Cartão RFID</label>
                            <input
                                type="text"
                                id="uid_rfid"
                                name="uid_rfid"
                                class="form-control"
                                placeholder="Ex: A1B2C3D4"
                                maxlength="20"
                                autocomplete="off"
                                value="<?= htmlspecialchars($_POST['uid_rfid'] ?? '') ?>"
                            >
                        </div>

                        <!-- Seleção de Máquina -->
                        <div class="form-group">
                            <label class="form-label" for="maquina">⚙️ Selecione a Máquina</label>
                            <select id="maquina" name="maquina" class="form-control">
                                <option value="">— Escolha a máquina —</option>
                                <?php foreach ($maquinas as $key => $nome): ?>
                                    <option value="<?= $key ?>" <?= ($_POST['maquina'] ?? '') === $key ? 'selected' : '' ?>>
                                        <?= $nome ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Ação -->
                        <div class="form-group">
                            <label class="form-label" for="acao">⚡ Ação</label>
                            <select id="acao" name="acao" class="form-control">
                                <option value="">— Selecione a ação —</option>
                                <option value="ligar"    <?= ($_POST['acao'] ?? '') === 'ligar'    ? 'selected' : '' ?>>▶ Tentar Ligar</option>
                                <option value="desligar" <?= ($_POST['acao'] ?? '') === 'desligar' ? 'selected' : '' ?>>⏹ Desligar</option>
                            </select>
                        </div>

                        <!-- Botão -->
                        <div class="form-group">
                            <label class="form-label" style="visibility:hidden">Ação</label>
                            <button type="submit" name="simular" class="btn-simular">
                                📡 Simular Leitura RFID
                            </button>
                        </div>
                    </div><!-- /.simulator-grid -->

                    <!-- Dica de UIDs válidos -->
                    <div class="uid-exemplos">
                        <strong>💡 UIDs cadastrados (clique para copiar):</strong>
                        <?php foreach ($uids_validos as $uid => $op): ?>
                            <span class="uid-chip" onclick="document.getElementById('uid_rfid').value='<?= $uid ?>'" title="<?= $op['nome'] ?>">
                                <?= $uid ?>
                            </span>
                        <?php endforeach; ?>
                        <span style="opacity:.6">— ou use qualquer outro para testar bloqueio</span>
                    </div>
                </form>

                <!-- Resultado da Simulação (exibido após POST) -->
                <?php if ($resultado_simulacao): ?>
                    <a id="simulador"></a>
                    <div class="resultado-simulacao <?= $resultado_simulacao['tipo'] ?>">
                        <div class="res-icon">
                            <?= $resultado_simulacao['tipo'] === 'sucesso' ? '✅' : '🚫' ?>
                        </div>
                        <div>
                            <strong><?= $resultado_simulacao['titulo'] ?></strong>
                            <div class="res-detail"><?= $resultado_simulacao['detalhe'] ?></div>
                        </div>
                    </div>
                <?php endif; ?>

            </div><!-- /.card-body -->
        </div><!-- /.simulator-card -->

        <!-- ============================================================
             GRÁFICOS - LINHA 1 (Rosca + Barras)
             ============================================================ -->
        <div class="section-title">📊 Análise de Dados & Monitoramento</div>

        <div class="section-grid-2 mb-20">

            <!-- Gráfico Rosca: Tentativas de Acesso -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title"><span class="icon">🍩</span> Tentativas de Acesso</div>
                        <div class="card-subtitle">Liberados vs. Bloqueados — últimos 30 dias</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-wrapper" style="max-height:260px; display:flex; justify-content:center;">
                        <canvas id="graficoRosca"></canvas>
                    </div>
                </div>
            </div>

            <!-- Gráfico de Barras: Horários de Pico -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title"><span class="icon">📈</span> Horários de Pico</div>
                        <div class="card-subtitle">Uso das máquinas por faixa de horário</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-wrapper">
                        <canvas id="graficoBarras"></canvas>
                    </div>
                </div>
            </div>

        </div><!-- /.section-grid-2 -->

        <!-- Gráfico de Linha: Operações por dia da semana -->
        <div class="card mb-20">
            <div class="card-header">
                <div>
                    <div class="card-title"><span class="icon">📉</span> Operações Realizadas por Dia da Semana</div>
                    <div class="card-subtitle">Número de operações aprovadas — semana atual</div>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-wrapper">
                    <canvas id="graficoLinha" style="max-height:220px;"></canvas>
                </div>
            </div>
        </div>

        <!-- ============================================================
             TABELA DE LOG DE ACESSOS
             ============================================================ -->
        <div class="section-title">🗒️ Log de Acessos Recentes</div>

        <div class="card mb-20">
            <div class="card-header">
                <div>
                    <div class="card-title"><span class="icon">📋</span> Últimos Acessos Registrados</div>
                    <div class="card-subtitle">Histórico de leituras RFID — sistema LockMachine</div>
                </div>
                <span style="font-size:.78rem; color:var(--texto-secundario);">
                    <?= count($log_exibicao) ?> registros exibidos
                </span>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>📅 Data / Hora</th>
                                <th>⚙️ Máquina</th>
                                <th>🏷️ UID Cartão</th>
                                <th>👷 Operador</th>
                                <th>🔒 Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($log_exibicao as $log): ?>
                                <tr>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($log['data']))) ?></td>
                                    <td><span class="maquina-chip"><?= htmlspecialchars($log['maquina']) ?></span></td>
                                    <td><span class="uid-mono"><?= htmlspecialchars($log['uid']) ?></span></td>
                                    <td><?= htmlspecialchars($log['operador']) ?></td>
                                    <td>
                                        <?php if ($log['status'] === 'aprovado'): ?>
                                            <span class="tag aprovado"><span class="tag-dot"></span> Aprovado</span>
                                        <?php else: ?>
                                            <span class="tag bloqueado"><span class="tag-dot"></span> Bloqueado</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /.content-area -->
</main><!-- /.main-content -->

<!-- ============================================================
     JAVASCRIPT — Gráficos Chart.js + Tema
     ============================================================ -->
<script>
/**
 * ============================================================
 * CONFIGURAÇÃO DOS GRÁFICOS — Chart.js
 * Dados estáticos simulando o ambiente industrial
 * ============================================================
 */

// Detecta o tema atual para as cores dos gráficos
function isTemaEscuro() {
    return document.documentElement.getAttribute('data-theme') === 'dark';
}

// Cores do projeto LinkWave
const CORES = {
    azulEscuro:   '#1B3D77',
    azulOpaco:    '#93B2E7',
    laranja:      '#FF9D17',
    laranjaOpaco: '#FFCF8E',
    verde:        '#16a34a',
    verdeBg:      'rgba(22,163,74,0.15)',
    vermelho:     '#dc2626',
    vermelhoBg:   'rgba(220,38,38,0.15)',
    azulBg:       'rgba(27,61,119,0.15)',
    laranjaBg:    'rgba(255,157,23,0.18)',
};

// Opções globais de tooltip personalizadas
const tooltipConfig = {
    backgroundColor: '#16243d',
    titleColor: '#93B2E7',
    bodyColor: '#cdd9ee',
    borderColor: '#1B3D77',
    borderWidth: 1,
    cornerRadius: 8,
    padding: 10,
};

/* ---- 1. GRÁFICO DE ROSCA — Tentativas de Acesso ---- */
const ctxRosca = document.getElementById('graficoRosca').getContext('2d');
const graficoRosca = new Chart(ctxRosca, {
    type: 'doughnut',
    data: {
        labels: ['Acesso Liberado', 'Acesso Bloqueado'],
        datasets: [{
            data: [73, 27],
            backgroundColor: [CORES.verde, CORES.vermelho],
            borderColor:     [CORES.verde, CORES.vermelho],
            borderWidth: 0,
            hoverOffset: 8,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        cutout: '68%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    font: { family: "'DM Sans', sans-serif", size: 13 },
                    color: isTemaEscuro() ? '#93B2E7' : '#1a2433',
                    usePointStyle: true,
                    pointStyleWidth: 10,
                }
            },
            tooltip: { ...tooltipConfig,
                callbacks: {
                    label: ctx => ` ${ctx.label}: ${ctx.parsed}%`
                }
            }
        }
    }
});

/* ---- 2. GRÁFICO DE BARRAS — Horários de Pico ---- */
const ctxBarras = document.getElementById('graficoBarras').getContext('2d');
const graficoBarras = new Chart(ctxBarras, {
    type: 'bar',
    data: {
        labels: ['06h','07h','08h','09h','10h','11h','12h','13h','14h','15h','16h','17h','18h'],
        datasets: [
            {
                label: 'Acessos Aprovados',
                data: [2, 5, 12, 18, 15, 14, 6, 11, 17, 13, 9, 7, 3],
                backgroundColor: CORES.azulBg,
                borderColor: CORES.azulOpaco,
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
            },
            {
                label: 'Acessos Bloqueados',
                data: [0, 1, 3, 2, 4, 1, 2, 1, 3, 2, 1, 0, 1],
                backgroundColor: CORES.vermelhoBg,
                borderColor: CORES.vermelho,
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                labels: {
                    font: { family: "'DM Sans', sans-serif", size: 12 },
                    color: isTemaEscuro() ? '#93B2E7' : '#1a2433',
                    usePointStyle: true,
                }
            },
            tooltip: tooltipConfig,
        },
        scales: {
            x: {
                grid: { color: isTemaEscuro() ? 'rgba(147,178,231,0.08)' : 'rgba(0,0,0,0.05)' },
                ticks: {
                    color: isTemaEscuro() ? '#7a94b8' : '#5a6a7e',
                    font: { family: "'DM Sans', sans-serif", size: 11 }
                }
            },
            y: {
                beginAtZero: true,
                grid: { color: isTemaEscuro() ? 'rgba(147,178,231,0.08)' : 'rgba(0,0,0,0.05)' },
                ticks: {
                    color: isTemaEscuro() ? '#7a94b8' : '#5a6a7e',
                    font: { family: "'DM Sans', sans-serif", size: 11 },
                    stepSize: 5,
                }
            }
        }
    }
});

/* ---- 3. GRÁFICO DE LINHA — Operações por Dia da Semana ---- */
const ctxLinha = document.getElementById('graficoLinha').getContext('2d');

// Gradiente para área sob a linha
const gradLinha = ctxLinha.createLinearGradient(0, 0, 0, 220);
gradLinha.addColorStop(0, 'rgba(255,157,23,0.35)');
gradLinha.addColorStop(1, 'rgba(255,157,23,0.02)');

const gradLinha2 = ctxLinha.createLinearGradient(0, 0, 0, 220);
gradLinha2.addColorStop(0, 'rgba(27,61,119,0.25)');
gradLinha2.addColorStop(1, 'rgba(27,61,119,0.01)');

const graficoLinha = new Chart(ctxLinha, {
    type: 'line',
    data: {
        labels: ['Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'],
        datasets: [
            {
                label: 'Operações Aprovadas',
                data: [24, 31, 28, 35, 40, 18, 8],
                fill: true,
                backgroundColor: gradLinha,
                borderColor: CORES.laranja,
                borderWidth: 2.5,
                pointBackgroundColor: CORES.laranja,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                tension: 0.4,
            },
            {
                label: 'Operações Bloqueadas',
                data: [3, 6, 4, 8, 5, 2, 1],
                fill: true,
                backgroundColor: gradLinha2,
                borderColor: CORES.azulEscuro,
                borderWidth: 2,
                pointBackgroundColor: CORES.azulEscuro,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                tension: 0.4,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                labels: {
                    font: { family: "'DM Sans', sans-serif", size: 12 },
                    color: isTemaEscuro() ? '#93B2E7' : '#1a2433',
                    usePointStyle: true,
                }
            },
            tooltip: tooltipConfig,
        },
        scales: {
            x: {
                grid: { color: isTemaEscuro() ? 'rgba(147,178,231,0.08)' : 'rgba(0,0,0,0.05)' },
                ticks: {
                    color: isTemaEscuro() ? '#7a94b8' : '#5a6a7e',
                    font: { family: "'DM Sans', sans-serif", size: 12 }
                }
            },
            y: {
                beginAtZero: true,
                grid: { color: isTemaEscuro() ? 'rgba(147,178,231,0.08)' : 'rgba(0,0,0,0.05)' },
                ticks: {
                    color: isTemaEscuro() ? '#7a94b8' : '#5a6a7e',
                    font: { family: "'DM Sans', sans-serif", size: 11 }
                }
            }
        }
    }
});

/* ============================================================
   ALTERNÂNCIA DE TEMA (Claro / Escuro)
   ============================================================ */
function alternarTema() {
    const html = document.documentElement;
    const atual = html.getAttribute('data-theme');
    const novo   = atual === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', novo);

    // Atualiza ícone do botão
    document.querySelector('.theme-toggle').textContent = novo === 'dark' ? '☀️' : '🌙';

    // Atualiza cor dos textos dos gráficos
    const corTexto = novo === 'dark' ? '#93B2E7' : '#1a2433';
    const corGrade = novo === 'dark' ? 'rgba(147,178,231,0.08)' : 'rgba(0,0,0,0.05)';
    const corTick  = novo === 'dark' ? '#7a94b8' : '#5a6a7e';

    [graficoBarras, graficoLinha].forEach(g => {
        g.options.scales.x.grid.color = corGrade;
        g.options.scales.y.grid.color = corGrade;
        g.options.scales.x.ticks.color = corTick;
        g.options.scales.y.ticks.color = corTick;
        g.options.plugins.legend.labels.color = corTexto;
        g.update();
    });

    graficoRosca.options.plugins.legend.labels.color = corTexto;
    graficoRosca.update();

    // Salva preferência no localStorage
    localStorage.setItem('lm_tema', novo);
}

// Restaura tema salvo ao carregar a página
(function() {
    const temaSalvo = localStorage.getItem('lm_tema');
    if (temaSalvo === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        document.querySelector('.theme-toggle').textContent = '☀️';
    }
})();
</script>

</body>
</html>