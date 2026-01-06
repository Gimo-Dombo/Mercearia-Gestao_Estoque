function toggleAdvancedFilters() {
    const panel = document.getElementById('filtersPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}

function showRelatorioModal() {
    document.getElementById('relatorioModal').style.display = 'block';
}

function fecharModal() {
    document.getElementById('relatorioModal').style.display = 'none';
}

function exportarFornecedores() {
    alert('Exportando dados dos fornecedores...');
}