$(document).ready(function() {
  // Atualizar dados ao mudar filtros
  $('#filtro-estado, #data-selecionada').change(function() {
    const estado = $('#filtro-estado').val();
    const data = $('#data-selecionada').val();
    window.location.href = `?estado=${estado}&data=${data}`;
  });

  // Botão de atualizar
  $('#btn-atualizar').click(function() {
    location.reload();
  });

  // Botão novo pedido
  $('#btn-novo-pedido').click(function() {
    window.location.href = 'novo_pedido.php';
  });

  // Ações de pedido
  $(document).on('click', '.btn-marcar-pronto', function() {
    const pedidoId = $(this).data('id');
    showModal(
      'Marcar como Pronto', 
      'Deseja marcar este pedido como pronto para entrega?',
      function() {
        updatePedidoStatus(pedidoId, 'pronto');
      }
    );
  });

  $(document).on('click', '.btn-entregar', function() {
    const pedidoId = $(this).data('id');
    showModal(
      'Confirmar Entrega', 
      'Deseja confirmar a entrega deste pedido?',
      function() {
        updatePedidoStatus(pedidoId, 'entregue');
      }
    );
  });

  // Modal functions
  $('.close-modal, #modal-cancel').click(function() {
    $('#modal-confirmacao').hide();
  });

  function showModal(title, message, confirmCallback) {
    $('#modal-title').text(title);
    $('#modal-message').text(message);
    $('#modal-confirm').off('click').click(function() {
      confirmCallback();
      $('#modal-confirmacao').hide();
    });
    $('#modal-confirmacao').show();
  }

  function updatePedidoStatus(pedidoId, estado) {
    $.ajax({
      url: 'atualizar_pedido1.php',
      type: 'POST',
      data: { id: pedidoId, estado: estado },
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          showToast('success', response.message);
          setTimeout(() => location.reload(), 1500);
        } else {
          showToast('error', response.message);
        }
      },
      error: function() {
        showToast('error', 'Erro ao processar a requisição');
      }
    });
  }

  function showToast(type, message) {
    const toast = $(`<div class="toast toast-${type}">${message}</div>`);
    $('body').append(toast);
    setTimeout(() => toast.fadeOut(() => toast.remove()), 3000);
  }

  // Notificações em tempo real (simulação)
  setInterval(checkNotifications, 30000);
  
  function checkNotifications() {
    $.get('check_notifications.php', function(data) {
      if (data.count > 0) {
        $('.notifications .badge').text(data.count).show();
      } else {
        $('.notifications .badge').hide();
      }
    }, 'json');
  }
});