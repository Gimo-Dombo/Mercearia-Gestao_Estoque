document.getElementById('store-settings').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('atualizar_configuracoes.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Configurações atualizadas com sucesso!');
            // Atualizar o nome da mercearia no cabeçalho sem recarregar
            document.querySelector('.logo span').textContent = data.nome_mercearia;
        } else {
            alert('Erro: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ocorreu um erro ao atualizar as configurações');
    });
});