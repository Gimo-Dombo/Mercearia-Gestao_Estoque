<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulado Bancário Avançado - Moçambique</title>
    <style>
        :root {
            --primary: #0b1324;
            --secondary: #121a2e;
            --accent: #4cc9f0;
            --accent-dark: #2a8fb0;
            --text: #e6edf7;
            --muted: #9fb2d9;
            --correct: #22c55e;
            --incorrect: #ef4444;
            --warning: #f59e0b;
            --border: rgba(255, 255, 255, 0.1);
            --card-bg: rgba(255, 255, 255, 0.05);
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
            max-width: 1200px;
            margin: 0 auto;
            background: var(--secondary);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        header {
            background: var(--primary);
            padding: 25px;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
        
        h1 {
            font-size: 32px;
            margin-bottom: 10px;
            color: var(--accent);
        }
        
        .subtitle {
            color: var(--muted);
            font-size: 18px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .dashboard {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            padding: 20px;
        }
        
        .stats-panel {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--border);
        }
        
        .stat-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .stat-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .stat-label {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 18px;
            font-weight: bold;
        }
        
        .progress-container {
            background: var(--primary);
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
        }
        
        .progress-bar {
            flex-grow: 1;
            height: 12px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            margin: 0 20px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--accent);
            border-radius: 6px;
            transition: width 0.5s ease;
            width: 0%;
        }
        
        .stages-container {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding: 0 10px;
        }
        
        .stage-marker {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid transparent;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .stage-marker.active {
            background: var(--accent);
            color: var(--primary);
            border-color: var(--accent-dark);
            transform: scale(1.1);
        }
        
        .stage-marker.completed {
            background: var(--correct);
            color: var(--primary);
        }
        
        .question-container {
            padding: 25px;
            max-height: 60vh;
            overflow-y: auto;
        }
        
        .question {
            margin-bottom: 25px;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border);
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            align-items: center;
        }
        
        .question-number {
            font-weight: bold;
            color: var(--accent);
            font-size: 18px;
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
            transition: all 0.2s;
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
        
        .report-section {
            margin-top: 30px;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border);
        }
        
        .report-title {
            font-size: 20px;
            margin-bottom: 15px;
            color: var(--accent);
        }
        
        .report-description {
            color: var(--muted);
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        textarea {
            width: 100%;
            min-height: 150px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            font-family: inherit;
            resize: vertical;
        }
        
        textarea:focus {
            outline: none;
            border-color: var(--accent);
        }
        
        .navigation {
            display: flex;
            justify-content: space-between;
            padding: 20px 25px;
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
        }
        
        .score-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(var(--accent) 0%, var(--primary) 0%);
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .score-inner {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        
        .score-value {
            font-size: 32px;
            font-weight: bold;
            color: var(--accent);
        }
        
        .score-label {
            font-size: 14px;
            color: var(--muted);
        }
        
        .score-text {
            text-align: center;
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
            background: var(--card-bg);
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
            display: block;
            margin: 30px auto 0;
        }
        
        .attempt-history {
            margin-top: 30px;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 12px;
        }
        
        .history-title {
            font-size: 20px;
            margin-bottom: 15px;
            color: var(--accent);
        }
        
        .history-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .history-item:last-child {
            border-bottom: none;
        }
        
        @media (max-width: 968px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
            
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
            
            .stages-container {
                flex-wrap: wrap;
                gap: 10px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Simulado Bancário Avançado - Moçambique</h1>
            <p class="subtitle">Avaliação completa de conhecimentos bancários com sistema de pontuação e relatórios</p>
        </header>
        
        <div class="dashboard">
            <div class="stats-panel">
                <h2>Estatísticas</h2>
                <div class="stat-item">
                    <div class="stat-label">Tentativa Atual</div>
                    <div class="stat-value" id="current-attempt">1</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Média de Acertos</div>
                    <div class="stat-value" id="average-score">0%</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Etapa Atual</div>
                    <div class="stat-value" id="current-stage">1/8</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Questões Respondidas</div>
                    <div class="stat-value" id="answered-questions">0/238</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Erros Permitidos</div>
                    <div class="stat-value" id="remaining-errors">4</div>
                </div>
            </div>
            
            <div>
                <div class="progress-container">
                    <div id="progress-text">Etapa 1 de 8: Atendimento ao Cliente</div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <div id="score">Pontuação: 0%</div>
                </div>
                
                <div class="stages-container">
                    <div class="stage-marker active">1</div>
                    <div class="stage-marker">2</div>
                    <div class="stage-marker">3</div>
                    <div class="stage-marker">4</div>
                    <div class="stage-marker">5</div>
                    <div class="stage-marker">6</div>
                    <div class="stage-marker">7</div>
                    <div class="stage-marker">8</div>
                </div>
                
                <div class="question-container" id="question-container">
                    <!-- As questões serão inseridas aqui via JavaScript -->
                </div>
                
                <div class="navigation">
                    <button class="btn-prev" id="prev-btn" disabled>Etapa Anterior</button>
                    <button class="btn-next" id="next-btn">Próxima Etapa</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Configurações do simulado
        const STAGES = [
            { name: "Atendimento ao Cliente", questions: 30 },
            { name: "Sistema Bancário Nacional", questions: 30 },
            { name: "Falsificação/Contrafação", questions: 30 },
            { name: "Ética e Compliance", questions: 30 },
            { name: "Operações de Caixa", questions: 30 },
            { name: "Meios de Pagamento", questions: 30 },
            { name: "Legislação Bancária", questions: 38 },
            { name: "Casos Práticos e Relatórios", questions: 40 }
        ];
        
        const TOTAL_QUESTIONS = STAGES.reduce((total, stage) => total + stage.questions, 0);
        const MAX_ALLOWED_ERRORS = 4;
        
        // Relatórios para a última etapa
        const REPORT_TOPICS = [
            "Falsificação de notas e moedas",
            "Contrafação de documentos bancários",
            "Branqueamento de capitais",
            "Cliente agressivo e arrogante"
        ];
        
        // Gerar questões (em um cenário real, estas seriam pré-definidas)
        function generateQuestions() {
            const questions = [];
            let id = 1;
            
            for (let stageIndex = 0; stageIndex < STAGES.length; stageIndex++) {
                const stage = STAGES[stageIndex];
                const isLastStage = stageIndex === STAGES.length - 1;
                
                for (let i = 0; i < stage.questions; i++) {
                    if (isLastStage && i >= stage.questions - REPORT_TOPICS.length) {
                        // Adicionar questões de relatório na última etapa
                        const topicIndex = i - (stage.questions - REPORT_TOPICS.length);
                        questions.push({
                            id: `Q${id}`,
                            tipo: 'report',
                            enunciado: `Elabore um relatório sobre: ${REPORT_TOPICS[topicIndex]}`,
                            topico: 'Relatórios',
                            reportTopic: REPORT_TOPICS[topicIndex]
                        });
                    } else {
                        // Gerar questões regulares (múltipla escolha ou verdadeiro/falso)
                        const isTF = Math.random() > 0.5;
                        const topics = ['Atendimento', 'Sistema Bancário', 'Falsificação', 'Ética', 'Operações', 'Pagamentos', 'Legislação'];
                        
                        questions.push({
                            id: `Q${id}`,
                            tipo: isTF ? 'tf' : 'mc',
                            enunciado: `Questão ${id} - Esta é uma questão de exemplo sobre ${topics[stageIndex % topics.length]}. Qual é a resposta correta?`,
                            opcoes: isTF ? {} : {
                                'A': 'Opção A',
                                'B': 'Opção B',
                                'C': 'Opção C',
                                'D': 'Opção D'
                            },
                            correta: isTF ? (Math.random() > 0.5 ? 'V' : 'F') : ['A', 'B', 'C', 'D'][Math.floor(Math.random() * 4)],
                            topico: topics[stageIndex % topics.length]
                        });
                    }
                    id++;
                }
            }
            
            return questions;
        }
        
        // Variáveis de estado
        let currentStage = 0;
        let currentAttempt = 1;
        let attemptHistory = [];
        let userAnswers = new Array(TOTAL_QUESTIONS).fill(null);
        let userReports = new Array(REPORT_TOPICS.length).fill('');
        const questions = generateQuestions();
        
        // Elementos DOM
        const questionContainer = document.getElementById('question-container');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const progressText = document.getElementById('progress-text');
        const progressFill = document.getElementById('progress-fill');
        const scoreElement = document.getElementById('score');
        const currentAttemptElement = document.getElementById('current-attempt');
        const averageScoreElement = document.getElementById('average-score');
        const currentStageElement = document.getElementById('current-stage');
        const answeredQuestionsElement = document.getElementById('answered-questions');
        const remainingErrorsElement = document.getElementById('remaining-errors');
        const stageMarkers = document.querySelectorAll('.stage-marker');
        
        // Inicializar o simulado
        function init() {
            loadFromLocalStorage();
            showStage(currentStage);
            updateProgress();
            updateNavigation();
            updateStats();
            
            // Adicionar event listeners
            prevBtn.addEventListener('click', goToPreviousStage);
            nextBtn.addEventListener('click', goToNextStage);
            
            // Atualizar marcadores de estágio
            updateStageMarkers();
        }
        
        // Mostrar estágio atual
        function showStage(stageIndex) {
            const startIndex = STAGES.slice(0, stageIndex).reduce((sum, stage) => sum + stage.questions, 0);
            const endIndex = startIndex + STAGES[stageIndex].questions;
            const stageQuestions = questions.slice(startIndex, endIndex);
            
            questionContainer.innerHTML = '';
            
            stageQuestions.forEach((question, index) => {
                const globalIndex = startIndex + index;
                const questionElement = createQuestionElement(question, globalIndex);
                questionContainer.appendChild(questionElement);
            });
            
            // Atualizar texto de progresso
            progressText.textContent = `Etapa ${stageIndex + 1} de ${STAGES.length}: ${STAGES[stageIndex].name}`;
            
            // Restaurar respostas se já existirem
            stageQuestions.forEach((question, index) => {
                const globalIndex = startIndex + index;
                if (userAnswers[globalIndex] !== null) {
                    if (question.tipo === 'report') {
                        const reportIndex = globalIndex - (TOTAL_QUESTIONS - REPORT_TOPICS.length);
                        const textarea = questionContainer.querySelector(`#report-${reportIndex}`);
                        if (textarea) {
                            textarea.value = userReports[reportIndex] || '';
                        }
                    } else {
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
            
            questionDiv.appendChild(questionHeader);
            questionDiv.appendChild(questionText);
            
            if (question.tipo === 'report') {
                const reportIndex = index - (TOTAL_QUESTIONS - REPORT_TOPICS.length);
                const reportSection = document.createElement('div');
                reportSection.className = 'report-section';
                
                const reportTitle = document.createElement('div');
                reportTitle.className = 'report-title';
                reportTitle.textContent = `Relatório: ${question.reportTopic}`;
                
                const reportDescription = document.createElement('div');
                reportDescription.className = 'report-description';
                reportDescription.textContent = 'Elabore um relatório detalhado sobre o tema acima, incluindo procedimentos, ações recomendadas e medidas preventivas.';
                
                const textarea = document.createElement('textarea');
                textarea.id = `report-${reportIndex}`;
                textarea.placeholder = 'Digite seu relatório aqui...';
                
                textarea.addEventListener('input', () => {
                    userReports[reportIndex] = textarea.value;
                    userAnswers[index] = textarea.value ? 'REPORT_SUBMITTED' : null;
                    updateStats();
                    updateNavigation();
                    saveToLocalStorage();
                });
                
                reportSection.appendChild(reportTitle);
                reportSection.appendChild(reportDescription);
                reportSection.appendChild(textarea);
                questionDiv.appendChild(reportSection);
            } else {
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
                            updateStats();
                            updateNavigation();
                            saveToLocalStorage();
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
                        updateStats();
                        updateNavigation();
                        saveToLocalStorage();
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
                        updateStats();
                        updateNavigation();
                        saveToLocalStorage();
                    });
                    
                    const falseText = document.createElement('span');
                    falseText.textContent = 'Falso';
                    
                    falseOption.appendChild(falseInput);
                    falseOption.appendChild(falseText);
                    
                    trueFalseContainer.appendChild(trueOption);
                    trueFalseContainer.appendChild(falseOption);
                    optionsContainer.appendChild(trueFalseContainer);
                }
                
                questionDiv.appendChild(optionsContainer);
            }
            
            return questionDiv;
        }
        
        // Atualizar barra de progresso
        function updateProgress() {
            const totalAnswered = userAnswers.filter(answer => answer !== null).length;
            const progressPercentage = (totalAnswered / TOTAL_QUESTIONS) * 100;
            progressFill.style.width = `${progressPercentage}%`;
        }
        
        // Atualizar navegação
        function updateNavigation() {
            // Botão anterior
            prevBtn.disabled = currentStage === 0;
            
            // Botão próximo
            if (currentStage === STAGES.length - 1) {
                nextBtn.textContent = 'Finalizar Simulado';
                nextBtn.className = 'btn-submit';
                nextBtn.removeEventListener('click', goToNextStage);
                nextBtn.addEventListener('click', finishSimulation);
            } else {
                nextBtn.textContent = 'Próxima Etapa';
                nextBtn.className = 'btn-next';
                nextBtn.removeEventListener('click', finishSimulation);
                nextBtn.addEventListener('click', goToNextStage);
            }
            
            // Verificar se todas as questões do estágio foram respondidas
            const startIndex = STAGES.slice(0, currentStage).reduce((sum, stage) => sum + stage.questions, 0);
            const endIndex = startIndex + STAGES[currentStage].questions;
            const stageAnswers = userAnswers.slice(startIndex, endIndex);
            const allAnswered = stageAnswers.every(answer => answer !== null);
            
            nextBtn.disabled = !allAnswered;
        }
        
        // Atualizar estatísticas
        function updateStats() {
            const totalAnswered = userAnswers.filter(answer => answer !== null).length;
            const correctAnswers = calculateScore().correct;
            const scorePercentage = totalAnswered > 0 ? Math.round((correctAnswers / totalAnswered) * 100) : 0;
            
            const errorsMade = totalAnswered - correctAnswers;
            const remainingErrors = Math.max(0, MAX_ALLOWED_ERRORS - errorsMade);
            
            currentAttemptElement.textContent = currentAttempt;
            averageScoreElement.textContent = calculateAverageScore() + '%';
            currentStageElement.textContent = `${currentStage + 1}/${STAGES.length}`;
            answeredQuestionsElement.textContent = `${totalAnswered}/${TOTAL_QUESTIONS}`;
            remainingErrorsElement.textContent = remainingErrors;
            scoreElement.textContent = `Pontuação: ${scorePercentage}%`;
            
            // Atualizar marcadores de estágio
            updateStageMarkers();
        }
        
        // Calcular pontuação
        function calculateScore() {
            let correct = 0;
            let totalScorable = 0;
            
            userAnswers.forEach((answer, index) => {
                const question = questions[index];
                if (answer !== null && question.tipo !== 'report') {
                    totalScorable++;
                    if (answer === question.correta) {
                        correct++;
                    }
                }
            });
            
            return { correct, total: totalScorable };
        }
        
        // Calcular pontuação média
        function calculateAverageScore() {
            if (attemptHistory.length === 0) return 0;
            
            const totalScore = attemptHistory.reduce((sum, attempt) => sum + attempt.score, 0);
            return Math.round(totalScore / attemptHistory.length);
        }
        
        // Atualizar marcadores de estágio
        function updateStageMarkers() {
            stageMarkers.forEach((marker, index) => {
                marker.classList.remove('active', 'completed');
                
                if (index === currentStage) {
                    marker.classList.add('active');
                } else if (index < currentStage) {
                    marker.classList.add('completed');
                }
            });
        }
        
        // Ir para o estágio anterior
        function goToPreviousStage() {
            if (currentStage > 0) {
                currentStage--;
                showStage(currentStage);
                updateProgress();
                updateNavigation();
                updateStats();
            }
        }
        
        // Ir para o próximo estágio
        function goToNextStage() {
            if (currentStage < STAGES.length - 1) {
                currentStage++;
                showStage(currentStage);
                updateProgress();
                updateNavigation();
                updateStats();
            }
        }
        
        // Finalizar simulação e mostrar resultados
        function finishSimulation() {
            const score = calculateScore();
            const scorePercentage = score.total > 0 ? Math.round((score.correct / score.total) * 100) : 0;
            const errorsMade = score.total - score.correct;
            
            // Adicionar à história de tentativas
            attemptHistory.push({
                attempt: currentAttempt,
                score: scorePercentage,
                correct: score.correct,
                total: score.total,
                date: new Date().toLocaleDateString()
            });
            
            // Verificar se passou (máximo de 4 erros)
            const passed = errorsMade <= MAX_ALLOWED_ERRORS;
            
            // Mostrar resultados
            showResults(scorePercentage, score.correct, score.total, passed);
            
            // Preparar para próxima tentativa
            currentAttempt++;
            userAnswers = new Array(TOTAL_QUESTIONS).fill(null);
            userReports = new Array(REPORT_TOPICS.length).fill('');
            currentStage = 0;
            
            // Salvar no localStorage
            saveToLocalStorage();
        }
        
        // Mostrar resultados
        function showResults(scorePercentage, correct, total, passed) {
            const resultsHTML = `
                <div class="results-container">
                    <div class="score-circle">
                        <div class="score-inner">
                            <div class="score-value">${scorePercentage}%</div>
                            <div class="score-label">Pontuação</div>
                        </div>
                    </div>
                    
                    <div class="score-text">
                        ${passed ? '✅ Parabéns! Você foi aprovado.' : '❌ Você não atingiu a pontuação mínima.'}
                    </div>
                    
                    <div class="score-text">
                        Acertou ${correct} de ${total} questões (${scorePercentage}%)
                    </div>
                    
                    ${attemptHistory.length > 1 ? `
                        <div class="attempt-history">
                            <div class="history-title">Histórico de Tentativas</div>
                            ${attemptHistory.map(attempt => `
                                <div class="history-item">
                                    <span>Tentativa ${attempt.attempt} (${attempt.date}):</span>
                                    <span>${attempt.score}% (${attempt.correct}/${attempt.total})</span>
                                </div>
                            `).join('')}
                        </div>
                    ` : ''}
                    
                    <button class="restart-btn" onclick="location.reload()">Nova Tentativa</button>
                </div>
            `;
            
            questionContainer.innerHTML = resultsHTML;
            document.querySelector('.navigation').style.display = 'none';
            progressText.textContent = 'Simulado Finalizado';
            progressFill.style.width = '100%';
        }
        
        // Salvar no localStorage
        function saveToLocalStorage() {
            const data = {
                currentAttempt,
                attemptHistory,
                userAnswers,
                userReports,
                currentStage
            };
            
            localStorage.setItem('bankSimulationData', JSON.stringify(data));
        }
        
        // Carregar do localStorage
        function loadFromLocalStorage() {
            const savedData = localStorage.getItem('bankSimulationData');
            
            if (savedData) {
                const data = JSON.parse(savedData);
                currentAttempt = data.currentAttempt || 1;
                attemptHistory = data.attemptHistory || [];
                userAnswers = data.userAnswers || new Array(TOTAL_QUESTIONS).fill(null);
                userReports = data.userReports || new Array(REPORT_TOPICS.length).fill('');
                currentStage = data.currentStage || 0;
            }
        }
        
        // Iniciar o simulado quando a página carregar
        window.onload = init;
    </script>
</body>
</html>