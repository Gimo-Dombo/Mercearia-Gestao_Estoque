/**
 * Script principal para funcionalidades do sistema
 */

$(document).ready(function() {
    // ========== GERENCIAR_EQUIPE.PHP ==========
    
    // Visualizar detalhes do membro
    $(document).on('click', '.btn-visualizar', function(e) {
        e.preventDefault();
        const membroId = $(this).data('id');
        
        $.ajax({
            url: 'ajax/detalhes_membro.php',
            type: 'GET',
            data: { id: membroId },
            success: function(response) {
                $('#detalhes-membro').html(response);
                $('#modalMembro').modal('show');
            },
            error: function() {
                alert('Erro ao carregar detalhes do membro');
            }
        });
    });
    
    // Remover membro da equipe
    $(document).on('click', '.btn-remover', function(e) {
        e.preventDefault();
        const membroId = $(this).data('id');
        
        if (confirm('Tem certeza que deseja remover este membro da equipe?')) {
            $.ajax({
                url: 'ajax/remover_membro.php',
                type: 'POST',
                data: { id: membroId },
                success: function() {
                    location.reload();
                },
                error: function() {
                    alert('Erro ao remover membro');
                }
            });
        }
    });
    
    // ========== REUNIAO_EQUIPE.PHP ==========
    
    // Visualizar detalhes da reunião
    $(document).on('click', '.btn-detalhes', function(e) {
        e.preventDefault();
        const reuniaoId = $(this).data('id');
        
        $.ajax({
            url: 'ajax/detalhes_reuniao.php',
            type: 'GET',
            data: { id: reuniaoId },
            success: function(response) {
                $('#detalhes-reuniao').html(response);
                $('#modalReuniao').modal('show');
            },
            error: function() {
                alert('Erro ao carregar detalhes da reunião');
            }
        });
    });
    
    // Cancelar reunião
    $(document).on('click', '.btn-cancelar', function(e) {
        e.preventDefault();
        const reuniaoId = $(this).data('id');
        
        if (confirm('Tem certeza que deseja cancelar esta reunião?')) {
            $.ajax({
                url: 'ajax/cancelar_reuniao.php',
                type: 'POST',
                data: { id: reuniaoId },
                success: function() {
                    location.reload();
                },
                error: function() {
                    alert('Erro ao cancelar reunião');
                }
            });
        }
    });
    
    // ========== PEDIDOS_REPOSICAO.PHP ==========
    
    // Visualizar detalhes do pedido
    $(document).on('click', '.btn-detalhes-pedido', function(e) {
        e.preventDefault();
        const pedidoId = $(this).data('id');
        
        $.ajax({
            url: 'ajax/detalhes_pedido.php',
            type: 'GET',
            data: { id: pedidoId },
            success: function(response) {
                $('#detalhes-pedido').html(response);
                $('#modalPedido').modal('show');
            },
            error: function() {
                alert('Erro ao carregar detalhes do pedido');
            }
        });
    });
    
    // Validação do formulário de pedido
    $('#form-pedido').submit(function() {
        let peloMenosUmItem = false;
        
        $('.quantidade').each(function() {
            if (parseInt($(this).val()) > 0) {
                peloMenosUmItem = true;
                return false; // Sai do loop
            }
        });
        
        if (!peloMenosUmItem) {
            alert('Selecione pelo menos um item para pedir');
            return false;
        }
        
        return true;
    });
    
    // ========== FUNÇÕES GERAIS ==========
    
    // Inicializar tooltips
    $('[data-toggle="tooltip"]').tooltip();
    
    // Configuração de datatables
    if ($.fn.DataTable) {
        $('.table').DataTable({
            responsive: true,
            language: {
                url: '//cdn.datatables.net/plug-ins/1.10.25/i18n/Portuguese-Brasil.json'
            }
        });
    }
    
    // Notificações
    function showNotification(message, type = 'success') {
        const notification = $(`
            <div class="alert alert-${type} notification">
                ${message}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        `);
        
        $('.container').prepend(notification);
        
        setTimeout(() => {
            notification.fadeOut(() => notification.remove());
        }, 5000);
    }
    
    // Fechar notificações
    $(document).on('click', '.notification .close', function() {
        $(this).parent().fadeOut();
    });
    
    // Verificar se há notificações na URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('success')) {
        showNotification('Operação realizada com sucesso!');
    }
});