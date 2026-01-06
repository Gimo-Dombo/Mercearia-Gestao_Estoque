$(document).ready(function() {
    const localizacao = {
        "Mocambique": {
            "Maputo Cidade": {
                "Cidade de Maputo": {
                    "Distrito Municipal KaMpfumu": ["Alto Maé A", "Alto Maé B", "Central A", "Central B", "Central C", "Coop", "Malhangalene A", "Malhangalene B", "Polana-Cimento A", "Polana-Cimento B", "Sommerschield"],
                    "Distrito Municipal Nlhamankulu": ["Aeroporto A", "Aeroporto B", "Chamanculo A", "Chamanculo B", "Chamanculo C", "Chamanculo D", "Malanga", "Minkadjuine", "Munhuana", "Unidade 7", "Xipamanine"],
                    "Distrito Municipal KaMaxakeni": ["Mafalala", "Maxaquene A", "Maxaquene B", "Maxaquene C", "Maxaquene D", "Polana Caniço A", "Polana Caniço B", "Urbanização"],
                    "Distrito Municipal KaMavota": ["3 de Fevereiro", "Albazine", "Costa do Sol", "F.P.L.M.", "Ferroviário", "Hulene A", "Hulene B", "Laulane", "Mahotas", "Mavalane A", "Mavalane B"]
                },
                "Maputo Cidade adiante": {
                    "Distrito Municipal KaTembe": ["Inguide", "Incassane", "Guachene", "Chali", "Chamissava"],
                    "Distrito Municipal KaNyaka": ["Ribzwene", "Inguane", "Nhanquene"]
                }
            },
            "Maputo Provincia": {
                "Posto Administrativo Boane": {
                    "Distrito de Boane": ["Vila de Boane", "Eduardo Mondlane", "Gueguegue"],
                    "Distrito Magude": ["Bairro G", "Bairro H"],
                    "Distrito Manhiça": ["Bairro G", "Bairro H"],
                    "Distrito Marracuene": ["Bairro G", "Bairro H"],
                    "Distrito Matola": ["Bairro G", "Bairro H"],
                    "Distrito Matutuíne": ["Bairro G", "Bairro H"],
                    "Distrito Moamba": ["Bairro G", "Bairro H"],
                    "Distrito Namaacha": ["Bairro G", "Bairro H"]
                },
                "Posto Administrativo de Matola-Rio": {
                    "Matola-Rio Sede": ["Bairro G", "Bairro H"]
                },
                "Distrito de Marracuene": {
                    "Posto Administrativo de Machubo": ["Macandza", "Thaula"],
                    "Posto Administrativo de Marracuene": ["Vila de Marracuene", "Marracuene", "Michafutene", "Nhomgonhama"]
                }
            },
            "Gaza": {
                "Xai-xai": {
                    "Distrito Municipal 5": ["Bairro I", "Bairro J"]
                }
            }
        },
        "Africa do Sul": {
            "Gauteng": {
                "Joanesburg": {
                    "Distrito Municipal 6": ["Bairro K", "Bairro L"]
                }
            },
            "Pretoria": {
                "Pretoria City": {
                    "Distrito Municipal 7": ["Bairro M", "Bairro N"]
                }
            }
        }
    };

    // Atualizar províncias com base no país selecionado
    $("#pais").on("change", function() {
        const paisSelecionado = $(this).val();
        const provincias = localizacao[paisSelecionado] || {};

        $("#provincia").empty().append('<option value="">Selecione uma província</option>');
        $("#cidade").empty().append('<option value="">Selecione uma cidade</option>');
        $("#distrito_municipal").empty().append('<option value="">Selecione um distrito municipal</option>');
        $("#bairro").empty().append('<option value="">Selecione um bairro</option>');

        $.each(provincias, function(provincia, cidades) {
            $("#provincia").append(new Option(provincia, provincia));
        });
    });

    // Atualizar cidades ou postos administrativos com base na província selecionada
    $("#provincia").on("change", function() {
        const paisSelecionado = $("#pais").val();
        const provinciaSelecionada = $(this).val();
        const cidades = localizacao[paisSelecionado][provinciaSelecionada] || {};

        $("#cidade").empty().append('<option value="">Selecione uma cidade</option>');
        $("#distrito_municipal").empty().append('<option value="">Selecione um distrito municipal</option>');
        $("#bairro").empty().append('<option value="">Selecione um bairro</option>');

        if (provinciaSelecionada === "Maputo Provincia") {
            // Se for Maputo Província, carregar postos administrativos
            $.each(cidades, function(posto, distritos) {
                $("#cidade").append(new Option(posto, posto));
            });
        } else {
            // Para outras províncias, carregar cidades diretamente
            $.each(cidades, function(cidade, distritos) {
                $("#cidade").append(new Option(cidade, cidade));
            });
        }
    });

    // Atualizar distritos municipais com base na cidade ou posto administrativo selecionado
    $("#cidade").on("change", function() {
        const paisSelecionado = $("#pais").val();
        const provinciaSelecionada = $("#provincia").val();
        const cidadeSelecionada = $(this).val();
        const distritos = localizacao[paisSelecionado][provinciaSelecionada][cidadeSelecionada] || {};

        $("#distrito_municipal").empty().append('<option value="">Selecione um distrito municipal</option>');
        $("#bairro").empty().append('<option value="">Selecione um bairro</option>');

        $.each(distritos, function(distrito, bairros) {
            $("#distrito_municipal").append(new Option(distrito, distrito));
        });
    });

    // Atualizar bairros com base no distrito municipal selecionado
    $("#distrito_municipal").on("change", function() {
        const paisSelecionado = $("#pais").val();
        const provinciaSelecionada = $("#provincia").val();
        const cidadeSelecionada = $("#cidade").val();
        const distritoSelecionado = $(this).val();
        const bairros = localizacao[paisSelecionado][provinciaSelecionada][cidadeSelecionada][distritoSelecionado] || [];

        $("#bairro").empty().append('<option value="">Selecione um bairro</option>');
        $.each(bairros, function(index, bairro) {
            $("#bairro").append(new Option(bairro, bairro));
        });
    });

    // Exibir o campo de "Tipo de Carta" para motoristas
    $("#tipo_usuario").on("change", function() {
        const tipo = $(this).val();
        if (tipo === "motorista") {
            $("#tipo_carta_container").show();
        } else {
            $("#tipo_carta_container").hide();
        }
    });

    // Calcular idade com base na data de nascimento
    $("#data_nascimento").on("change", function() {
        const dataNascimento = new Date($(this).val());
        const hoje = new Date();
        const idade = hoje.getFullYear() - dataNascimento.getFullYear();
        const mes = hoje.getMonth() - dataNascimento.getMonth();
        if (mes < 0 || (mes === 0 && hoje.getDate() < dataNascimento.getDate())) {
            idade--;
        }
        $("#idade").text(idade);
    });

    // Validação de senha
    $("#form-cadastro-usuario").on("submit", function(event) {
        const senha = $("#senha").val();
        const confirmarSenha = $("#confirmar_senha").val();

        if (senha !== confirmarSenha) {
            alert("As senhas não coincidem.");
            event.preventDefault();
        }
    });
});