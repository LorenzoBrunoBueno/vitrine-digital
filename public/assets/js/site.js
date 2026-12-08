/* Interatividade da área pública (progressive enhancement:
   tudo funciona sem JavaScript, o script só melhora a experiência). */
document.addEventListener('DOMContentLoaded', () => {
    // Vitrine: ao trocar a edição, aplica o filtro imediatamente (RF16).
    document.querySelectorAll('[data-autoenvio]').forEach((campo) => {
        campo.addEventListener('change', () => campo.form.submit());
    });

    // Galeria: abre a imagem ampliada no modal.
    const modal = document.getElementById('modal-imagem');
    if (modal) {
        modal.addEventListener('show.bs.modal', (evento) => {
            const gatilho = evento.relatedTarget;
            const img = modal.querySelector('img');
            img.src = gatilho.dataset.imagem;
            img.alt = gatilho.dataset.alt || '';
            modal.querySelector('.modal-title').textContent = gatilho.dataset.alt || 'Imagem';
        });
    }
});
