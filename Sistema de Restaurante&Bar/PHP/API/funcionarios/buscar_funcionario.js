$(document).ready(function() {
    // Abrir modal de edição
    $('.btn-edit').click(function() {
        const id = $(this).data('id');
        
        // Buscar dados do funcionário via AJAX
        $.ajax({
            url: 'buscar_funcionario.php',
            type: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function(func) {
                if(func) {
                    $('#edit_id').val(func.id);
                    $('#edit_nome').val(func.nome);
                    $('#edit_apelido').val(func.apelido || '');
                    $('#edit_email').val(func.email);
                    $('#edit_celular').val(func.celular);
                    $('#edit_cargo').val(func.cargo);
                    $('#edit_bairro').val(func.bairro);
                    
                    $('#editStaffModal').fadeIn();
                } else {
                    alert('Funcionário não encontrado!');
                }
            },
            error: function() {
                alert('Erro ao carregar dados do funcionário!');
            }
        });
    });

    // Submeter formulário de edição
    $('#editStaffForm').submit(function(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).text('Salvando...');
        
        $.ajax({
            url: 'processar_funcionario.php',
            type: 'POST',
            data: formData,
            success: function(response) {
                if(response.success) {
                    alert('Funcionário atualizado com sucesso!');
                    $('#editStaffModal').fadeOut();
                    location.reload(); // Recarregar a página para ver as alterações
                } else {
                    alert(response.message || 'Erro ao atualizar funcionário!');
                }
            },
            error: function() {
                alert('Erro na comunicação com o servidor!');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('Salvar Alterações');
            }
        });
    });

    // Abrir modal de confirmação de exclusão
    $('.btn-delete').click(function() {
        const id = $(this).data('id');
        $('#delete_id').val(id);
        $('#deleteConfirmModal').fadeIn();
    });

    // Confirmar exclusão
    $('.btn-confirm-delete').click(function() {
        const id = $('#delete_id').val();
        const deleteBtn = $(this);
        deleteBtn.prop('disabled', true).text('Excluindo...');
        
        $.ajax({
            url: 'excluir_funcionario.php',
            type: 'POST',
            data: { id: id, excluir_funcionario: 1 },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    alert('Funcionário excluído com sucesso!');
                    $('#deleteConfirmModal').fadeOut();
                    location.reload(); // Recarregar a página para ver as alterações
                } else {
                    alert(response.message || 'Erro ao excluir funcionário!');
                }
            },
            error: function() {
                alert('Erro na comunicação com o servidor!');
            },
            complete: function() {
                deleteBtn.prop('disabled', false).text('Excluir');
            }
        });
    });

    // Fechar modais
    $('.close-modal, .btn-cancel').click(function() {
        $('.modal').fadeOut();
    });
});