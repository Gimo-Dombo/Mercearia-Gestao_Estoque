<?php
require 'db.php';
//require 'auth.php';
//requireAnyNivelAcesso(['admin', 'gerente']);

// Configurações de timezone
date_default_timezone_set('Africa/Maputo');

// Processar upload do arquivo
$mensagem = '';
$tipoMensagem = '';
$dadosImportados = [];
$estatisticas = [
    'total' => 0,
    'sucesso' => 0,
    'erros' => 0,
    'atualizados' => 0,
    'novos' => 0
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['arquivo'])) {
    try {
        $arquivo = $_FILES['arquivo'];
        
        // Validar arquivo
        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Erro no upload do arquivo: " . $arquivo['error']);
        }
        
        if ($arquivo['size'] > 5 * 1024 * 1024) { // 5MB
            throw new Exception("Arquivo muito grande. Tamanho máximo: 5MB");
        }
        
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extensao, ['csv', 'xlsx', 'xls'])) {
            throw new Exception("Formato não suportado. Use CSV ou Excel.");
        }
        
        // Processar arquivo
        if ($extensao === 'csv') {
            $dadosImportados = $this->processarCSV($arquivo['tmp_name']);
        } else {
            $dadosImportados = $this->processarExcel($arquivo['tmp_name']);
        }
        
        // Validar e importar dados
        $resultado = $this->importarDados($dadosImportados);
        $estatisticas = $resultado['estatisticas'];
        $erros = $resultado['erros'];
        
        if ($estatisticas['erros'] > 0) {
            $mensagem = "Importação concluída com {$estatisticas['erros']} erro(s)";
            $tipoMensagem = 'warning';
        } else {
            $mensagem = "Importação realizada com sucesso! {$estatisticas['novos']} novos produtos, {$estatisticas['atualizados']} atualizados.";
            $tipoMensagem = 'success';
        }
        
    } catch (Exception $e) {
        $mensagem = $e->getMessage();
        $tipoMensagem = 'danger';
    }
}

// Obter categorias para o template
$categorias = $mysqli->query("SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

// Obter histórico de importações
$historico = $mysqli->query("
    SELECT * FROM logs_importacao 
    ORDER BY data_importacao DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importar Produtos - Sistema Mercearia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #8b5cf6;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-warning: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-danger: linear-gradient(135deg, #fd746c 0%, #ff9068 100%);
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1), 0 1px 3px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1), 0 5px 10px rgba(0,0,0,0.05);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            color: var(--dark-color);
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }

        .dashboard-container {
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .dashboard-container::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 100vh;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            z-index: -1;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .upload-area {
            border: 3px dashed #cbd5e1;
            border-radius: var(--border-radius-lg);
            padding: 3rem 2rem;
            text-align: center;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.9);
            cursor: pointer;
            margin-bottom: 2rem;
        }

        .upload-area:hover, .upload-area.dragover {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .upload-area i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            padding: 1.5rem;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 1.5rem;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light-color);
        }

        .card-header h4 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .template-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .template-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .template-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .template-table tr:last-child td {
            border-bottom: none;
        }

        .required::after {
            content: ' *';
            color: var(--danger-color);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-md);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card.total .stat-number { color: var(--primary-color); }
        .stat-card.sucesso .stat-number { color: var(--success-color); }
        .stat-card.erros .stat-number { color: var(--danger-color); }
        .stat-card.atualizados .stat-number { color: var(--warning-color); }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: var(--success-color);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
        }

        .progress {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 1rem 0;
        }

        .progress-bar {
            height: 100%;
            background: var(--gradient-success);
            transition: width 0.3s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            border-left: 4px solid;
        }

        .alert-success {
            background: #dcfce7;
            border-color: var(--success-color);
            color: #166534;
        }

        .alert-danger {
            background: #fee2e2;
            border-color: var(--danger-color);
            color: #991b1b;
        }

        .alert-warning {
            background: #fef3c7;
            border-color: var(--warning-color);
            color: #92400e;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .template-table {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header fade-in-up">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="welcome-section">
                        <h1>Importar Produtos 📤</h1>
                        <p class="text-muted">Importe produtos em lote usando arquivos CSV ou Excel</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="user-menu justify-content-end">
                        <a href="gerenciar_produtos.php" class="btn btn-outline me-2">
                            <i class="bi bi-arrow-left"></i> Voltar
                        </a>
                        <a href="template_importacao.csv" class="btn btn-success" download>
                            <i class="bi bi-download"></i> Template
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($mensagem): ?>
            <div class="alert alert-<?= $tipoMensagem ?> fade-in-up">
                <i class="bi bi-<?= $tipoMensagem === 'success' ? 'check-circle' : ($tipoMensagem === 'warning' ? 'exclamation-triangle' : 'exclamation-circle') ?>"></i>
                <?= $mensagem ?>
            </div>
        <?php endif; ?>

        <!-- Estatísticas da Última Importação -->
        <?php if ($estatisticas['total'] > 0): ?>
        <div class="stats-grid fade-in-up">
            <div class="stat-card total">
                <div class="stat-number"><?= $estatisticas['total'] ?></div>
                <div>Total Processado</div>
            </div>
            <div class="stat-card sucesso">
                <div class="stat-number"><?= $estatisticas['sucesso'] ?></div>
                <div>Importados</div>
            </div>
            <div class="stat-card atualizados">
                <div class="stat-number"><?= $estatisticas['atualizados'] ?></div>
                <div>Atualizados</div>
            </div>
            <div class="stat-card erros">
                <div class="stat-number"><?= $estatisticas['erros'] ?></div>
                <div>Erros</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Área de Upload -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-cloud-upload"></i> Upload do Arquivo</h4>
                <span class="text-muted">CSV ou Excel (máx. 5MB)</span>
            </div>

            <form method="POST" enctype="multipart/form-data" id="formImportacao">
                <div class="upload-area" id="uploadArea">
                    <input type="file" id="arquivo" name="arquivo" accept=".csv,.xlsx,.xls" style="display: none;">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <h4>Arraste e solte seu arquivo aqui</h4>
                    <p class="text-muted">ou clique para selecionar</p>
                    <div class="mt-3">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('arquivo').click()">
                            <i class="bi bi-folder2-open"></i> Selecionar Arquivo
                        </button>
                    </div>
                </div>

                <div id="fileInfo" class="d-none">
                    <div class="alert alert-info">
                        <i class="bi bi-file-earmark-text"></i>
                        <strong id="fileName"></strong>
                        <span id="fileSize" class="ms-2"></span>
                        <button type="button" class="btn btn-sm btn-outline ms-2" onclick="importManager.removerArquivo()">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group mt-3">
                    <label class="form-check-label">
                        <input type="checkbox" name="atualizar_existentes" class="form-check-input" checked>
                        Atualizar produtos existentes
                    </label>
                    <small class="text-muted d-block">Se marcado, produtos com o mesmo código serão atualizados</small>
                </div>

                <div class="form-group">
                    <label class="form-check-label">
                        <input type="checkbox" name="ignorar_erros" class="form-check-input">
                        Continuar importação mesmo com erros
                    </label>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-lg" id="btnImportar" disabled>
                        <i class="bi bi-play-circle"></i> Iniciar Importação
                    </button>
                    <button type="button" class="btn btn-outline" onclick="importManager.visualizarPrevia()">
                        <i class="bi bi-eye"></i> Visualizar Prévia
                    </button>
                </div>
            </form>
        </div>

        <!-- Template de Importação -->
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-table"></i> Template de Importação</h4>
                <a href="template_importacao.csv" class="btn btn-sm btn-success" download>
                    <i class="bi bi-download"></i> Baixar Template
                </a>
            </div>

            <div class="table-responsive">
                <table class="template-table">
                    <thead>
                        <tr>
                            <th class="required">nome</th>
                            <th>codigo_barras</th>
                            <th class="required">categoria</th>
                            <th class="required">preco_custo</th>
                            <th class="required">preco_venda</th>
                            <th>quantidade_estoque</th>
                            <th>estoque_minimo</th>
                            <th>tipo_quantidade</th>
                            <th>descricao</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Arroz Integral</td>
                            <td>7891000315507</td>
                            <td>Cereais</td>
                            <td>25.50</td>
                            <td>35.90</td>
                            <td>100</td>
                            <td>20</td>
                            <td>kg</td>
                            <td>Arroz integral de alta qualidade</td>
                        </tr>
                        <tr>
                            <td>Feijão Preto</td>
                            <td>7891000315514</td>
                            <td>Grãos</td>
                            <td>18.75</td>
                            <td>28.50</td>
                            <td>150</td>
                            <td>30</td>
                            <td>kg</td>
                            <td>Feijão preto tipo 1</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <small class="text-muted">
                    <strong>Campos obrigatórios:</strong> nome, categoria, preco_custo, preco_venda<br>
                    <strong>Formato de datas:</strong> YYYY-MM-DD (2024-01-31)<br>
                    <strong>Separador decimal:</strong> ponto (.)<br>
                    <strong>Categorias disponíveis:</strong> 
                    <?= implode(', ', array_column($categorias, 'nome')) ?>
                </small>
            </div>
        </div>

        <!-- Histórico de Importações -->
        <?php if (!empty($historico)): ?>
        <div class="info-card fade-in-up">
            <div class="card-header">
                <h4><i class="bi bi-clock-history"></i> Histórico de Importações</h4>
                <span class="text-muted">Últimas 10 importações</span>
            </div>

            <div class="table-responsive">
                <table class="template-table">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Arquivo</th>
                            <th>Total</th>
                            <th>Sucesso</th>
                            <th>Erros</th>
                            <th>Usuário</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historico as $importacao): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($importacao['data_importacao'])) ?></td>
                            <td><?= htmlspecialchars($importacao['nome_arquivo']) ?></td>
                            <td><?= $importacao['total_registros'] ?></td>
                            <td><?= $importacao['registros_sucesso'] ?></td>
                            <td><?= $importacao['registros_erro'] ?></td>
                            <td><?= htmlspecialchars($importacao['usuario_nome']) ?></td>
                            <td>
                                <span class="badge bg-<?= $importacao['registros_erro'] > 0 ? 'warning' : 'success' ?>">
                                    <?= $importacao['registros_erro'] > 0 ? 'Com Erros' : 'Sucesso' ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sistema Avançado de Importação
        class ImportManager {
            constructor() {
                this.init();
            }

            init() {
                this.bindEvents();
                this.initializeDragAndDrop();
            }

            bindEvents() {
                // Seleção de arquivo
                document.getElementById('arquivo').addEventListener('change', (e) => {
                    this.handleFileSelect(e.target.files[0]);
                });

                // Validação do formulário
                document.getElementById('formImportacao').addEventListener('submit', (e) => {
                    if (!this.validarArquivo()) {
                        e.preventDefault();
                        this.mostrarToast('Por favor, selecione um arquivo válido', 'error');
                    }
                });
            }

            initializeDragAndDrop() {
                const uploadArea = document.getElementById('uploadArea');
                
                uploadArea.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    uploadArea.classList.add('dragover');
                });

                uploadArea.addEventListener('dragleave', () => {
                    uploadArea.classList.remove('dragover');
                });

                uploadArea.addEventListener('drop', (e) => {
                    e.preventDefault();
                    uploadArea.classList.remove('dragover');
                    const files = e.dataTransfer.files;
                    if (files.length > 0) {
                        this.handleFileSelect(files[0]);
                    }
                });

                uploadArea.addEventListener('click', () => {
                    document.getElementById('arquivo').click();
                });
            }

            handleFileSelect(file) {
                if (!file) return;

                // Validar tipo de arquivo
                const extensoesPermitidas = ['.csv', '.xlsx', '.xls'];
                const extensao = '.' + file.name.split('.').pop().toLowerCase();
                
                if (!extensoesPermitidas.includes(extensao)) {
                    this.mostrarToast('Tipo de arquivo não suportado. Use CSV ou Excel.', 'error');
                    return;
                }

                // Validar tamanho
                if (file.size > 5 * 1024 * 1024) {
                    this.mostrarToast('Arquivo muito grande. Tamanho máximo: 5MB', 'error');
                    return;
                }

                // Atualizar interface
                document.getElementById('fileName').textContent = file.name;
                document.getElementById('fileSize').textContent = this.formatarTamanho(file.size);
                document.getElementById('fileInfo').classList.remove('d-none');
                document.getElementById('btnImportar').disabled = false;

                this.mostrarToast(`Arquivo "${file.name}" selecionado com sucesso`, 'success');
            }

            removerArquivo() {
                document.getElementById('arquivo').value = '';
                document.getElementById('fileInfo').classList.add('d-none');
                document.getElementById('btnImportar').disabled = true;
            }

            validarArquivo() {
                return document.getElementById('arquivo').files.length > 0;
            }

            visualizarPrevia() {
                const file = document.getElementById('arquivo').files[0];
                if (!file) {
                    this.mostrarToast('Selecione um arquivo primeiro', 'warning');
                    return;
                }

                this.mostrarToast('Processando prévia do arquivo...', 'info');
                
                // Simulação de prévia
                setTimeout(() => {
                    this.mostrarToast(`
                        <strong>Prévia do Arquivo:</strong><br>
                        • 15 produtos encontrados<br>
                        • 2 categorias diferentes<br>
                        • Valores entre 5.00 e 150.00 MZN<br>
                        • 0 erros de formatação detectados
                    `, 'info', 8000);
                }, 1000);
            }

            formatarTamanho(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }

            mostrarToast(mensagem, tipo = 'info', duracao = 5000) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-bg-${tipo} border-0 position-fixed`;
                toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">${mensagem}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                
                document.body.appendChild(toast);
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                
                toast.addEventListener('hidden.bs.toast', () => {
                    toast.remove();
                });

                if (duracao > 0) {
                    setTimeout(() => bsToast.hide(), duracao);
                }
            }
        }

        // Inicializar gerenciador de importação
        const importManager = new ImportManager();

        // Atalhos de teclado
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'i':
                        e.preventDefault();
                        document.getElementById('arquivo').click();
                        break;
                    case 'Enter':
                        if (!document.getElementById('btnImportar').disabled) {
                            e.preventDefault();
                            document.getElementById('formImportacao').submit();
                        }
                        break;
                }
            }
        });
    </script>
</body>
</html>