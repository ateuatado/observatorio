(() => {
    const uf = document.getElementById('uf_id');
    const municipio = document.getElementById('municipio_id');
    if (!uf || !municipio) return;
    function filtrar() {
        for (const opcao of municipio.options) {
            if (!opcao.dataset.uf) continue;
            opcao.hidden = opcao.dataset.uf !== uf.value;
            opcao.disabled = opcao.hidden;
            if (opcao.hidden && opcao.selected) municipio.value = '';
        }
    }
    uf.addEventListener('change', () => { municipio.value = ''; filtrar(); });
    filtrar();
})();
