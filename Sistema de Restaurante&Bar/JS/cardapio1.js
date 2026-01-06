$(document).ready(function() {
    // Variáveis globais
    const API_URL = 'cardapio.php';
    
    // ===== FUNÇÕES AUXILIARES =====
    function showMessage(element, message, isSuccess) {
        element.html(message);
        element.removeClass('success error');
        element.addClass(isSuccess ? 'success' : 'error');
        element.show();
        
        setTimeout(() => {
            element.fadeOut();
        }, 3000);
    }
    
    function loadCardapioDia() {
        $.get(API_URL, { action: 'listar_cardapio' }, function(response) {
            if (response.success) {
                renderCardapio(response.data, '#lista_cardapio');
                populateSelect(response.data, '#selectUpdateCardapio');
            }
        }, 'json').fail(function() {
            showMessage($('#updateMessage'), 'Erro ao carregar cardápio', false);
        });
    }
    
    function loadCardapioBar() {
        $.get(API_URL, { action: 'listar_bar' }, function(response) {
            if (response.success) {
                renderCardapio(response.data, '#lista_bar');
                populateSelect(response.data, '#selectUpdateBar');
            }
        }, 'json').fail(function() {
            showMessage($('#mensagem'), 'Erro ao carregar cardápio do bar', false);
        });
    }
    
    function renderCardapio(itens, container) {
        const $container = $(container);
        $container.empty();
        
        itens.forEach(item => {
            const card = `
                <div class="card" data-id="${item.id}">
                    <img src="${item.imagem || 'img/placeholder.jpg'}" alt="${item.nome}" class="card-img">
                    <div class="card-body">
                        <span class="card-category">${item.categoria}</span>
                        <h3 class="card-title">${item.nome}</h3>
                        <p class="card-price">${item.preco.toFixed(2)} MZN</p>
                        <p class="card-desc">${item.descricao}</p>
                        <button class="btn-edit" data-id="${item.id}">Editar</button>
                        <button class="btn-delete" data-id="${item.id}">Remover</button>
                    </div>
                </div>
            `;
            $container.append(card);
        });
    }
    
    function populateSelect(itens, selectId) {
        const $select = $(selectId);
        $select.empty().append('<option value="">Selecione um item</option>');
        
        itens.forEach(item => {
            $select.append(`<option value="${item.id}">${item.nome} (${item.categoria})</option>`);
        });
    }
    
    // ===== EVENT HANDLERS =====
    // Formulário de cadastro do cardápio do dia
    $('#formCardapioDia').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'inserir_cardapio');
        
        $.ajax({
            url: API_URL,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showMessage($('#updateMessage'), 'Item adicionado com sucesso!', true);
                    loadCardapioDia();
                    this.reset();
                }
            }.bind(this),
            error: function() {
                showMessage($('#updateMessage'), 'Erro ao adicionar item', false);
            }
        });
    });
    
    // Formulário de cadastro do cardápio do bar
    $('#formCardapioBar').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'inserir_bar');
        
        $.ajax({
            url: API_URL,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showMessage($('#mensagem'), 'Bebida adicionada com sucesso!', true);
                    loadCardapioBar();
                    this.reset();
                }
            }.bind(this),
            error: function() {
                showMessage($('#mensagem'), 'Erro ao adicionar bebida', false);
            }
        });
    });
    
    // Selecionar item para edição (cardápio do dia)
    $('#selectUpdateCardapio').on('change', function() {
        const id = $(this).val();
        if (!id) return;
        
        $.get(API_URL, { 
            action: 'buscar_item',
            id: id,
            tipo: 'dia'
        }, function(response) {
            if (response.success) {
                const item = response.data;
                $('#update_id').val(item.id);
                $('#update_nome').val(item.nome);
                $('#update_categoria').val(item.categoria);
                $('#update_preco').val(item.preco);
                $('#update_descricao').val(item.descricao);
            }
        }, 'json').fail(function() {
            showMessage($('#updateMessage'), 'Erro ao carregar item', false);
        });
    });
    
    // Formulário de atualização do cardápio do dia
    $('#formAtualizaCardapioDia').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'atualizar_cardapio');
        
        $.ajax({
            url: API_URL,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showMessage($('#updateMessage'), 'Item atualizado com sucesso!', true);
                    loadCardapioDia();
                }
            },
            error: function() {
                showMessage($('#updateMessage'), 'Erro ao atualizar item', false);
            }
        });
    });
    
    // Selecionar item para edição (cardápio do bar)
    $('#selectUpdateBar').on('change', function() {
        const id = $(this).val();
        if (!id) return;
        
        $.get(API_URL, { 
            action: 'buscar_item',
            id: id,
            tipo: 'bar'
        }, function(response) {
            if (response.success) {
                const item = response.data;
                $('#formAtualizarBar input[name="id"]').val(item.id);
                $('#formAtualizarBar #categoria').val(item.categoria);
                $('#formAtualizarBar #nome').val(item.nome);
                $('#formAtualizarBar input[name="preco"]').val(item.preco);
                $('#formAtualizarBar #descricao').val(item.descricao);
            }
        }, 'json').fail(function() {
            showMessage($('#mensagem'), 'Erro ao carregar item do bar', false);
        });
    });
    
    // Formulário de atualização do cardápio do bar
    $('#formAtualizarBar').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'atualizar_bar');
        
        $.ajax({
            url: API_URL,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showMessage($('#mensagem'), 'Item do bar atualizado com sucesso!', true);
                    loadCardapioBar();
                }
            },
            error: function() {
                showMessage($('#mensagem'), 'Erro ao atualizar item do bar', false);
            }
        });
    });
    
    // Remover item do cardápio do dia
    $(document).on('click', '#lista_cardapio .btn-delete', function() {
        const id = $(this).data('id');
        if (!confirm('Tem certeza que deseja remover este item?')) return;
        
        $.ajax({
            url: API_URL,
            type: 'DELETE',
            data: { action: 'remover_cardapio', id: id },
            success: function(response) {
                if (response.success) {
                    showMessage($('#updateMessage'), 'Item removido com sucesso!', true);
                    loadCardapioDia();
                }
            },
            error: function() {
                showMessage($('#updateMessage'), 'Erro ao remover item', false);
            }
        });
    });
    
    // Remover item do bar
    $(document).on('click', '#lista_bar .btn-delete', function() {
        const id = $(this).data('id');
        if (!confirm('Tem certeza que deseja remover esta bebida?')) return;
        
        $.ajax({
            url: API_URL,
            type: 'DELETE',
            data: { action: 'remover_bar', id: id },
            success: function(response) {
                if (response.success) {
                    showMessage($('#mensagem'), 'Bebida removida com sucesso!', true);
                    loadCardapioBar();
                }
            },
            error: function() {
                showMessage($('#mensagem'), 'Erro ao remover bebida', false);
            }
        });
    });
    
    // Editar item (abre formulário)
    $(document).on('click', '.btn-edit', function() {
        const id = $(this).data('id');
        const isBar = $(this).closest('#lista_bar').length > 0;
        
        if (isBar) {
            $('#selectUpdateBar').val(id).trigger('change');
            $('html, body').animate({
                scrollTop: $('#formAtualizarBar').offset().top - 20
            }, 500);
        } else {
            $('#selectUpdateCardapio').val(id).trigger('change');
            $('html, body').animate({
                scrollTop: $('#update_cardapio_dia').offset().top - 20
            }, 500);
        }
    });
    
    // ===== INICIALIZAÇÃO =====
    loadCardapioDia();
    loadCardapioBar();
});