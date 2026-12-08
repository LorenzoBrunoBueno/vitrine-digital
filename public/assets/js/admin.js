/* Interatividade do painel administrativo. */
document.addEventListener('DOMContentLoaded', () => {
    // Confirmação antes de ações destrutivas
    document.querySelectorAll('form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirmar)) e.preventDefault();
        });
    });

    // Envia o formulário ao trocar o select (ex.: situação na lista de trabalhos)
    document.querySelectorAll('[data-autoenvio]').forEach((campo) => {
        campo.addEventListener('change', () => campo.form.submit());
    });

    // Subáreas: mostra apenas as da área selecionada
    const area = document.getElementById('area_id');
    const subarea = document.getElementById('subarea_id');
    if (area && subarea) {
        const filtrar = () => {
            subarea.querySelectorAll('option[data-area]').forEach((op) => {
                const visivel = op.dataset.area === area.value;
                op.hidden = !visivel;
                op.disabled = !visivel;
                if (!visivel && op.selected) subarea.value = '';
            });
        };
        area.addEventListener('change', filtrar);
        filtrar();
    }

    // Vídeos/links: adiciona novas linhas
    const botao = document.getElementById('adicionar-link');
    if (botao) {
        let indice = document.querySelectorAll('#links .linha-link').length;
        botao.addEventListener('click', () => {
            const html = document.getElementById('modelo-link').innerHTML.replaceAll('__i__', indice++);
            document.getElementById('links').insertAdjacentHTML('beforeend', html);
        });
    }

    // Leva o foco para a lista de erros, se houver (acessibilidade)
    document.getElementById('erros')?.focus();
});
