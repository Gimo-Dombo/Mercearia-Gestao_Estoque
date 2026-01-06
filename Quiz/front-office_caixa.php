<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulado Bancário - Moçambique</title>
    <style>
        :root {
            --primary: #0b1324;
            --secondary: #121a2e;
            --accent: #4cc9f0;
            --text: #e6edf7;
            --muted: #9fb2d9;
            --correct: #22c55e;
            --incorrect: #ef4444;
            --border: rgba(255, 255, 255, 0.1);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0b1324, #0b152c);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: var(--secondary);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        header {
            background: var(--primary);
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
        
        h1 {
            font-size: 28px;
            margin-bottom: 10px;
            color: var(--accent);
        }
        
        .subtitle {
            color: var(--muted);
            font-size: 16px;
        }
        
        .progress-container {
            background: var(--primary);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
        }
        
        .progress-bar {
            flex-grow: 1;
            height: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
            margin: 0 15px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--accent);
            border-radius: 5px;
            transition: width 0.3s ease;
            width: 0%;
        }
        
        .question-container {
            padding: 25px;
        }
        
        .question {
            margin-bottom: 25px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            border: 1px solid var(--border);
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .question-number {
            font-weight: bold;
            color: var(--accent);
        }
        
        .question-category {
            color: var(--muted);
            font-size: 14px;
            background: rgba(255, 255, 255, 0.1);
            padding: 4px 10px;
            border-radius: 20px;
        }
        
        .question-text {
            font-size: 18px;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .options {
            display: grid;
            gap: 12px;
        }
        
        .option {
            display: flex;
            align-items: center;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.2s;
            border: 1px solid transparent;
        }
        
        .option:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .option.selected {
            border-color: var(--accent);
            background: rgba(76, 201, 240, 0.1);
        }
        
        .option input {
            margin-right: 12px;
        }
        
        .true-false-options {
            display: flex;
            gap: 15px;
        }
        
        .true-false-options .option {
            flex: 1;
            justify-content: center;
            font-weight: bold;
        }
        
        .true-option.selected {
            border-color: var(--correct);
            background: rgba(34, 197, 94, 0.1);
        }
        
        .false-option.selected {
            border-color: var(--incorrect);
            background: rgba(239, 68, 68, 0.1);
        }
        
        .navigation {
            display: flex;
            justify-content: space-between;
            padding: 20px;
            border-top: 1px solid var(--border);
        }
        
        button {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
        }
        
        .btn-prev {
            background: transparent;
            color: var(--muted);
            border: 1px solid var(--border);
        }
        
        .btn-prev:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .btn-next, .btn-submit {
            background: var(--accent);
            color: var(--primary);
        }
        
        .btn-next:hover, .btn-submit:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .btn-next:disabled {
            background: rgba(255, 255, 255, 0.1);
            color: var(--muted);
            cursor: not-allowed;
            transform: none;
        }
        
        .results-container {
            padding: 30px;
            text-align: center;
        }
        
        .score {
            font-size: 24px;
            margin-bottom: 20px;
            color: var(--accent);
        }
        
        .result-details {
            text-align: left;
            margin-top: 30px;
        }
        
        .result-item {
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
        }
        
        .correct {
            border-left: 4px solid var(--correct);
        }
        
        .incorrect {
            border-left: 4px solid var(--incorrect);
        }
        
        .result-question {
            margin-bottom: 10px;
        }
        
        .result-answer {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }
        
        .your-answer {
            color: var(--muted);
        }
        
        .correct-answer {
            color: var(--correct);
            font-weight: bold;
        }
        
        .incorrect-answer {
            color: var(--incorrect);
            font-weight: bold;
        }
        
        .restart-btn {
            margin-top: 20px;
            padding: 12px 25px;
            background: var(--accent);
            color: var(--primary);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .progress-container {
                flex-direction: column;
                gap: 10px;
            }
            
            .progress-bar {
                width: 100%;
                margin: 10px 0;
            }
            
            .true-false-options {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Simulado Bancário - Moçambique</h1>
            <p class="subtitle">Teste seus conhecimentos sobre atendimento, falsificação e sistema bancário</p>
        </header>
        
        <div class="progress-container">
            <div id="progress-text">Etapa 1 de 6</div>
            <div class="progress-bar">
                <div class="progress-fill" id="progress-fill"></div>
            </div>
            <div id="score">0/30</div>
        </div>
        
        <div class="question-container" id="question-container">
            <!-- As questões serão inseridas aqui via JavaScript -->
        </div>
        
        <div class="navigation">
            <button class="btn-prev" id="prev-btn" disabled>Anterior</button>
            <button class="btn-next" id="next-btn">Próxima</button>
        </div>
    </div>

    <script>
        // Questões do simulado
        const questions = [
            // Etapa 1: Atendimento ao Cliente (5 questões)
            {
                id: 'Q1',
                tipo: 'mc',
                enunciado: 'Qual deve ser a primeira atitude de um caixa ao atender o cliente?',
                opcoes: {
                    'A': 'Perguntar o valor da operação',
                    'B': 'Cumprimentar com cordialidade',
                    'C': 'Solicitar documentos de imediato',
                    'D': 'Oferecer produtos do banco'
                },
                correta: 'B',
                topico: 'Atendimento'
            },
            {
                id: 'Q2',
                tipo: 'mc',
                enunciado: 'Se um cliente não entende o procedimento, o caixa deve:',
                opcoes: {
                    'A': 'Repetir rapidamente',
                    'B': 'Ignorar e seguir o processo',
                    'C': 'Explicar em linguagem simples e clara',
                    'D': 'Encaminhar imediatamente'
                },
                correta: 'C',
                topico: 'Atendimento'
            },
            {
                id: 'Q3',
                tipo: 'mc',
                enunciado: 'Como lidar com um cliente agressivo?',
                opcoes: {
                    'A': 'Responder no mesmo tom',
                    'B': 'Pedir que volte outro dia',
                    'C': 'Manter a calma, ouvir e, se necessário, chamar o supervisor',
                    'D': 'Encerrar o atendimento'
                },
                correta: 'C',
                topico: 'Atendimento'
            },
            {
                id: 'Q4',
                tipo: 'mc',
                enunciado: 'Por que a confidencialidade é importante no atendimento bancário?',
                opcoes: {
                    'A': 'Para evitar filas',
                    'B': 'Para aumentar vendas',
                    'C': 'Para proteger dados do cliente e a credibilidade do banco',
                    'D': 'Para reduzir custos'
                },
                correta: 'C',
                topico: 'Atendimento'
            },
            {
                id: 'Q5',
                tipo: 'tf',
                enunciado: 'O caixa pode discutir assuntos de contas de clientes com colegas em áreas públicas da agência.',
                correta: 'F',
                topico: 'Atendimento'
            },
            
            // Etapa 2: Sistema Bancário Nacional (5 questões)
            {
                id: 'Q6',
                tipo: 'mc',
                enunciado: 'Qual é o órgão responsável por emitir a moeda em Moçambique?',
                opcoes: {
                    'A': 'MEF',
                    'B': 'Banco de Moçambique',
                    'C': 'Assembleia da República',
                    'D': 'INSS'
                },
                correta: 'B',
                topico: 'Sistema Bancário'
            },
            {
                id: 'Q7',
                tipo: 'mc',
                enunciado: 'Qual dos seguintes é um banco comercial em Moçambique?',
                opcoes: {
                    'A': 'INE',
                    'B': 'Millennium BIM',
                    'C': 'TRAC',
                    'D': 'INCM'
                },
                correta: 'B',
                topico: 'Sistema Bancário'
            },
            {
                id: 'Q8',
                tipo: 'mc',
                enunciado: 'O que significa NUIT?',
                opcoes: {
                    'A': 'Número Único de Identificação Tributária',
                    'B': 'Número Único de Identificação Técnica',
                    'C': 'Número Universal de Identidade Tributária',
                    'D': 'Núcleo Único de Informações Tributárias'
                },
                correta: 'A',
                topico: 'Sistema Bancário'
            },
            {
                id: 'Q9',
                tipo: 'mc',
                enunciado: 'O SIMO Rede é:',
                opcoes: {
                    'A': 'Sistema Interbancário de Pagamentos Moçambicano',
                    'B': 'Aplicativo de mobile money',
                    'C': 'Rede social do BM',
                    'D': 'Sistema apenas para operações internacionais'
                },
                correta: 'A',
                topico: 'Sistema de Pagamentos'
            },
            {
                id: 'Q10',
                tipo: 'tf',
                enunciado: 'Contas à ordem são destinadas à movimentação diária.',
                correta: 'V',
                topico: 'Sistema Bancário'
            },
            
            // Etapa 3: Falsificação/Contrafação (5 questões)
            {
                id: 'Q11',
                tipo: 'mc',
                enunciado: 'A falsificação de moeda consiste em:',
                opcoes: {
                    'A': 'Usar nota gasta',
                    'B': 'Produzir moeda totalmente falsa',
                    'C': 'Dobrar a nota',
                    'D': 'Danificar sem querer'
                },
                correta: 'B',
                topico: 'Falsificação'
            },
            {
                id: 'Q12',
                tipo: 'mc',
                enunciado: 'A contrafação consiste em:',
                opcoes: {
                    'A': 'Imitação/alteração fraudulenta de nota verdadeira',
                    'B': 'Desgaste natural',
                    'C': 'Criação oficial pelo BM',
                    'D': 'Apenas lavagem de dinheiro'
                },
                correta: 'A',
                topico: 'Falsificação'
            },
            {
                id: 'Q13',
                tipo: 'mc',
                enunciado: 'Qual NÃO é um elemento de segurança do Metical?',
                opcoes: {
                    'A': 'Fio de segurança',
                    'B': 'Marca d\'água',
                    'C': 'Microtexto',
                    'D': 'Código QR colorido'
                },
                correta: 'D',
                topico: 'Falsificação'
            },
            {
                id: 'Q14',
                tipo: 'mc',
                enunciado: 'Ao suspeitar de uma nota falsa, o caixa deve:',
                opcoes: {
                    'A': 'Rasgar a nota',
                    'B': 'Aceitar e avisar depois',
                    'C': 'Recusar/reter, registrar e comunicar o supervisor',
                    'D': 'Devolver sem registro'
                },
                correta: 'C',
                topico: 'Falsificação'
            },
            {
                id: 'Q15',
                tipo: 'tf',
                enunciado: 'Notas de maior valor tendem a ter mais elementos de segurança.',
                correta: 'V',
                topico: 'Falsificação'
            },
            
            // Etapa 4: Ética e Compliance (5 questões)
            {
                id: 'Q16',
                tipo: 'mc',
                enunciado: 'KYC (Know Your Customer) exige:',
                opcoes: {
                    'A': 'Conhecer apenas clientes VIP',
                    'B': 'Identificar e verificar a identidade dos clientes',
                    'C': 'Perguntar profissão somente',
                    'D': 'Somente coletar assinaturas'
                },
                correta: 'B',
                topico: 'Compliance'
            },
            {
                id: 'Q17',
                tipo: 'mc',
                enunciado: 'Se um cliente oferece gratificação para prioridade, o caixa deve:',
                opcoes: {
                    'A': 'Aceitar discretamente',
                    'B': 'Recusar e comunicar o supervisor',
                    'C': 'Aceitar se for valor pequeno',
                    'D': 'Aceitar se ninguém ver'
                },
                correta: 'B',
                topico: 'Ética'
            },
            {
                id: 'Q18',
                tipo: 'tf',
                enunciado: 'Sigilo bancário é dever de manter confidenciais dados e operações dos clientes.',
                correta: 'V',
                topico: 'Ética'
            },
            {
                id: 'Q19',
                tipo: 'tf',
                enunciado: 'Lavagem de dinheiro não precisa ser observada pelos caixas.',
                correta: 'F',
                topico: 'Compliance'
            },
            {
                id: 'Q20',
                tipo: 'mc',
                enunciado: 'Uma operação suspeita de branqueamento exige:',
                opcoes: {
                    'A': 'Ser ignorada',
                    'B': 'Registro e reporte conforme política interna',
                    'C': 'Aprovação do cliente',
                    'D': 'Destruição de documentos'
                },
                correta: 'B',
                topico: 'Compliance'
            },
            
            // Etapa 5: Operações de Caixa (5 questões)
            {
                id: 'Q21',
                tipo: 'mc',
                enunciado: 'Reconciliação de caixa é:',
                opcoes: {
                    'A': 'Contar somente dinheiro físico',
                    'B': 'Conferir saldo físico x saldo no sistema',
                    'C': 'Depositar no BM',
                    'D': 'Transferir a clientes'
                },
                correta: 'B',
                topico: 'Operações'
            },
            {
                id: 'Q22',
                tipo: 'mc',
                enunciado: 'Para abrir conta, normalmente exige-se:',
                opcoes: {
                    'A': 'Apenas nome completo',
                    'B': 'BI e NUIT',
                    'C': 'Carta de condução',
                    'D': 'Cartão de estudante'
                },
                correta: 'B',
                topico: 'Operações'
            },
            {
                id: 'Q23',
                tipo: 'mc',
                enunciado: 'Qual NÃO é função típica do caixa?',
                opcoes: {
                    'A': 'Receber depósitos',
                    'B': 'Efetuar levantamentos',
                    'C': 'Aprovar crédito de longo prazo',
                    'D': 'Receber serviços'
                },
                correta: 'C',
                topico: 'Operações'
            },
            {
                id: 'Q24',
                tipo: 'tf',
                enunciado: 'É adequado contar dinheiro fora da vista do cliente para evitar constrangimentos.',
                correta: 'F',
                topico: 'Operações'
            },
            {
                id: 'Q25',
                tipo: 'mc',
                enunciado: 'Ao detectar diferença no fechamento do caixa, você deve:',
                opcoes: {
                    'A': 'Ignorar se pequena',
                    'B': 'Repor do próprio bolso',
                    'C': 'Comunicar imediatamente o supervisor e registrar',
                    'D': 'Dividir com colegas'
                },
                correta: 'C',
                topico: 'Operações'
            },
            
            // Etapa 6: Meios de Pagamento e Tecnologia (5 questões)
            {
                id: 'Q26',
                tipo: 'mc',
                enunciado: 'Principais meios de pagamento em Moçambique:',
                opcoes: {
                    'A': 'Apenas dinheiro físico',
                    'B': 'Cartões, POS, transferências, mobile money',
                    'C': 'Somente cheques',
                    'D': 'Somente pagamentos internacionais'
                },
                correta: 'B',
                topico: 'Pagamentos'
            },
            {
                id: 'Q27',
                tipo: 'tf',
                enunciado: 'POS é um terminal usado para pagamentos com cartão.',
                correta: 'V',
                topico: 'Pagamentos'
            },
            {
                id: 'Q28',
                tipo: 'mc',
                enunciado: 'Em atendimento inclusivo, o caixa deve:',
                opcoes: {
                    'A': 'Tratar todos exatamente igual, sem ajustes',
                    'B': 'Adequar linguagem e oferecer prioridade a quem tem direito',
                    'C': 'Atender primeiro quem fala alto',
                    'D': 'Excluir clientes sem documentos'
                },
                correta: 'B',
                topico: 'Atendimento'
            },
            {
                id: 'Q29',
                tipo: 'tf',
                enunciado: 'Front-office é a área com contacto direto com clientes; back-office dá suporte interno.',
                correta: 'V',
                topico: 'Operações'
            },
            {
                id: 'Q30',
                tipo: 'mc',
                enunciado: 'Ao verificar identidade suspeita, o procedimento correto é:',
                opcoes: {
                    'A': 'Prosseguir se o valor for pequeno',
                    'B': 'Recusar a operação e solicitar documento válido',
                    'C': 'Anotar o nome verbal e seguir',
                    'D': 'Guardar cópia e liberar sem validação'
                },
                correta: 'B',
                topico: 'KYC'
            }
        ];

        // Variáveis de estado
        let currentStage = 1;
        let currentQuestionIndex = 0;
        const userAnswers = new Array(questions.length).fill(null);
        const STAGE_SIZE = 5;
        const TOTAL_STAGES = 6;

        // Elementos DOM
        const questionContainer = document.getElementById('question-container');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const progressText = document.getElementById('progress-text');
        const progressFill = document.getElementById('progress-fill');
        const scoreElement = document.getElementById('score');

        // Inicializar o simulado
        function init() {
            showStage(currentStage);
            updateProgress();
            updateNavigation();
            
            // Adicionar event listeners
            prevBtn.addEventListener('click', goToPreviousStage);
            nextBtn.addEventListener('click', goToNextStage);
        }

        // Mostrar estágio atual
        function showStage(stage) {
            const startIndex = (stage - 1) * STAGE_SIZE;
            const endIndex = startIndex + STAGE_SIZE;
            const stageQuestions = questions.slice(startIndex, endIndex);
            
            questionContainer.innerHTML = '';
            
            stageQuestions.forEach((question, index) => {
                const globalIndex = startIndex + index;
                const questionElement = createQuestionElement(question, globalIndex);
                questionContainer.appendChild(questionElement);
            });
            
            // Atualizar texto de progresso
            progressText.textContent = `Etapa ${stage} de ${TOTAL_STAGES}`;
            
            // Atualizar respostas se já existirem
            stageQuestions.forEach((question, index) => {
                const globalIndex = startIndex + index;
                if (userAnswers[globalIndex] !== null) {
                    const questionElement = questionContainer.children[index];
                    const options = questionElement.querySelectorAll('.option');
                    
                    if (question.tipo === 'mc') {
                        options.forEach(option => {
                            if (option.querySelector('input').value === userAnswers[globalIndex]) {
                                option.classList.add('selected');
                                option.querySelector('input').checked = true;
                            }
                        });
                    } else {
                        options.forEach(option => {
                            if (option.querySelector('input').value === userAnswers[globalIndex]) {
                                option.classList.add('selected');
                                option.querySelector('input').checked = true;
                            }
                        });
                    }
                }
            });
        }

        // Criar elemento de questão
        function createQuestionElement(question, index) {
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question';
            
            const questionHeader = document.createElement('div');
            questionHeader.className = 'question-header';
            
            const questionNumber = document.createElement('div');
            questionNumber.className = 'question-number';
            questionNumber.textContent = `Questão ${index + 1}`;
            
            const questionCategory = document.createElement('div');
            questionCategory.className = 'question-category';
            questionCategory.textContent = question.topico;
            
            questionHeader.appendChild(questionNumber);
            questionHeader.appendChild(questionCategory);
            
            const questionText = document.createElement('div');
            questionText.className = 'question-text';
            questionText.textContent = question.enunciado;
            
            const optionsContainer = document.createElement('div');
            optionsContainer.className = 'options';
            
            if (question.tipo === 'mc') {
                for (const [key, value] of Object.entries(question.opcoes)) {
                    const optionLabel = document.createElement('label');
                    optionLabel.className = 'option';
                    
                    const optionInput = document.createElement('input');
                    optionInput.type = 'radio';
                    optionInput.name = `question-${index}`;
                    optionInput.value = key;
                    
                    optionInput.addEventListener('change', () => {
                        // Remover seleção de outras opções
                        const options = optionsContainer.querySelectorAll('.option');
                        options.forEach(opt => opt.classList.remove('selected'));
                        
                        // Selecionar esta opção
                        optionLabel.classList.add('selected');
                        
                        // Salvar resposta
                        userAnswers[index] = key;
                        updateScore();
                    });
                    
                    const optionText = document.createElement('span');
                    optionText.innerHTML = `<b>${key}</b>) ${value}`;
                    
                    optionLabel.appendChild(optionInput);
                    optionLabel.appendChild(optionText);
                    optionsContainer.appendChild(optionLabel);
                }
            } else {
                // Questão verdadeiro/falso
                const trueFalseContainer = document.createElement('div');
                trueFalseContainer.className = 'true-false-options';
                
                // Opção Verdadeiro
                const trueOption = document.createElement('label');
                trueOption.className = 'option true-option';
                
                const trueInput = document.createElement('input');
                trueInput.type = 'radio';
                trueInput.name = `question-${index}`;
                trueInput.value = 'V';
                
                trueInput.addEventListener('change', () => {
                    const options = trueFalseContainer.querySelectorAll('.option');
                    options.forEach(opt => opt.classList.remove('selected'));
                    trueOption.classList.add('selected');
                    userAnswers[index] = 'V';
                    updateScore();
                });
                
                const trueText = document.createElement('span');
                trueText.textContent = 'Verdadeiro';
                
                trueOption.appendChild(trueInput);
                trueOption.appendChild(trueText);
                
                // Opção Falso
                const falseOption = document.createElement('label');
                falseOption.className = 'option false-option';
                
                const falseInput = document.createElement('input');
                falseInput.type = 'radio';
                falseInput.name = `question-${index}`;
                falseInput.value = 'F';
                
                falseInput.addEventListener('change', () => {
                    const options = trueFalseContainer.querySelectorAll('.option');
                    options.forEach(opt => opt.classList.remove('selected'));
                    falseOption.classList.add('selected');
                    userAnswers[index] = 'F';
                    updateScore();
                });
                
                const falseText = document.createElement('span');
                falseText.textContent = 'Falso';
                
                falseOption.appendChild(falseInput);
                falseOption.appendChild(falseText);
                
                trueFalseContainer.appendChild(trueOption);
                trueFalseContainer.appendChild(falseOption);
                optionsContainer.appendChild(trueFalseContainer);
            }
            
            questionDiv.appendChild(questionHeader);
            questionDiv.appendChild(questionText);
            questionDiv.appendChild(optionsContainer);
            
            return questionDiv;
        }

        // Atualizar barra de progresso
        function updateProgress() {
            const progressPercentage = (currentStage / TOTAL_STAGES) * 100;
            progressFill.style.width = `${progressPercentage}%`;
        }

        // Atualizar navegação
        function updateNavigation() {
            // Botão anterior
            prevBtn.disabled = currentStage === 1;
            
            // Botão próximo
            if (currentStage === TOTAL_STAGES) {
                nextBtn.textContent = 'Finalizar';
                nextBtn.className = 'btn-submit';
                nextBtn.removeEventListener('click', goToNextStage);
                nextBtn.addEventListener('click', showResults);
            } else {
                nextBtn.textContent = 'Próxima';
                nextBtn.className = 'btn-next';
                nextBtn.removeEventListener('click', showResults);
                nextBtn.addEventListener('click', goToNextStage);
            }
            
            // Verificar se todas as questões do estágio foram respondidas
            const startIndex = (currentStage - 1) * STAGE_SIZE;
            const endIndex = startIndex + STAGE_SIZE;
            const stageAnswers = userAnswers.slice(startIndex, endIndex);
            const allAnswered = stageAnswers.every(answer => answer !== null);
            
            nextBtn.disabled = !allAnswered;
        }

        // Ir para o estágio anterior
        function goToPreviousStage() {
            if (currentStage > 1) {
                currentStage--;
                showStage(currentStage);
                updateProgress();
                updateNavigation();
            }
        }

        // Ir para o próximo estágio
        function goToNextStage() {
            if (currentStage < TOTAL_STAGES) {
                currentStage++;
                showStage(currentStage);
                updateProgress();
                updateNavigation();
            }
        }

        // Atualizar pontuação
        function updateScore() {
            let score = 0;
            
            userAnswers.forEach((answer, index) => {
                if (answer !== null) {
                    const question = questions[index];
                    if (question.tipo === 'mc') {
                        if (answer === question.correta) {
                            score++;
                        }
                    } else {
                        if (answer === question.correta) {
                            score++;
                        }
                    }
                }
            });
            
            scoreElement.textContent = `${score}/${questions.length}`;
            updateNavigation();
        }

        // Mostrar resultados
        function showResults() {
            let score = 0;
            const results = [];
            
            userAnswers.forEach((answer, index) => {
                const question = questions[index];
                let isCorrect = false;
                
                if (answer !== null) {
                    if (question.tipo === 'mc') {
                        isCorrect = answer === question.correta;
                    } else {
                        isCorrect = answer === question.correta;
                    }
                }
                
                if (isCorrect) score++;
                
                results.push({
                    question: question.enunciado,
                    topic: question.topico,
                    yourAnswer: answer,
                    correctAnswer: question.correta,
                    isCorrect: isCorrect
                });
            });
            
            const percentage = Math.round((score / questions.length) * 100);
            
            questionContainer.innerHTML = `
                <div class="results-container">
                    <h2>Resultado do Simulado</h2>
                    <div class="score">Você acertou ${score} de ${questions.length} questões (${percentage}%)</div>
                    
                    <div class="result-details">
                        ${results.map((result, index) => `
                            <div class="result-item ${result.isCorrect ? 'correct' : 'incorrect'}">
                                <div class="result-question"><b>${index + 1}.</b> ${result.question}</div>
                                <div class="result-answer">
                                    <span class="your-answer">Sua resposta: ${result.yourAnswer || 'Não respondida'}</span>
                                    <span class="${result.isCorrect ? 'correct-answer' : 'incorrect-answer'}">Resposta correta: ${result.correctAnswer}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    
                    <button class="restart-btn" onclick="location.reload()">Fazer Novo Simulado</button>
                </div>
            `;
            
            // Esconder navegação
            document.querySelector('.navigation').style.display = 'none';
            progressText.textContent = 'Simulado Finalizado';
            progressFill.style.width = '100%';
        }

        // Iniciar o simulado quando a página carregar
        window.onload = init;
    </script>
</body>
</html>