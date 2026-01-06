function toggleAdvancedFilters() {
    const panel = document.getElementById('filtersPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}

function showMovimentacaoModal() {
    document.getElementById('movimentacaoModal').style.display = 'block';
}

function fecharModal() {
    document.getElementById('movimentacaoModal').style.display = 'none';
}

function salvarMovimentacao() {
    // Implementar salvamento da movimentação
    alert('Movimentação salva com sucesso!');
    fecharModal();
}

function exportarEstoque() {
    // Implementar exportação
    alert('Exportando dados do estoque...');
}