// Pede confirmação antes de ações como cancelar e remover.
document.addEventListener('submit', function (evento) {
    var botao = evento.submitter;
    var pergunta = (botao && botao.getAttribute('data-confirmar')) || evento.target.getAttribute('data-confirmar');
    if (pergunta && !window.confirm(pergunta)) {
        evento.preventDefault();
    }
});

// Troca de data na agenda sem precisar clicar em um botão.
var seletor = document.querySelector('input[data-enviar-ao-mudar]');
if (seletor) {
    seletor.addEventListener('change', function () {
        if (seletor.value) seletor.form.submit();
    });
}
