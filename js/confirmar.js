/**
 * js/confirmar.js
 * Caixa de confirmação própria do sistema (substitui o confirm() do navegador).
 *
 * Como usar: coloque o atributo data-confirmar no <form> que precisa de confirmação.
 *
 *   <form method="POST" action="..." data-confirmar="Excluir este lançamento?">
 *
 * Atributos opcionais:
 *   data-titulo="Excluir lançamento"   título da caixa
 *   data-botao="Excluir"               texto do botão de confirmar
 *
 * Se o JavaScript estiver desligado, o formulário é enviado normalmente (sem a pergunta).
 */
(function () {
    'use strict';

    let caixa = null;         // o elemento <dialog>, criado uma única vez
    let formPendente = null;  // formulário que espera a resposta do usuário

    /** Cria o <dialog> e coloca no fim da página. */
    function criarCaixa() {
        caixa = document.createElement('dialog');
        caixa.className = 'confirmacao';
        caixa.innerHTML =
            '<div class="confirmacao-icone" aria-hidden="true">!</div>' +
            '<h3 class="confirmacao-titulo"></h3>' +
            '<p class="confirmacao-texto"></p>' +
            '<div class="confirmacao-botoes">' +
            '  <button type="button" class="btn btn-cancelar" data-acao="cancelar">Cancelar</button>' +
            '  <button type="button" class="btn btn-perigo" data-acao="confirmar"></button>' +
            '</div>';

        document.body.appendChild(caixa);

        caixa.querySelector('[data-acao="cancelar"]').addEventListener('click', function () {
            caixa.close();
        });

        caixa.querySelector('[data-acao="confirmar"]').addEventListener('click', function () {
            const form = formPendente;
            caixa.close();
            // form.submit() envia sem disparar o evento "submit" de novo (não pergunta duas vezes)
            if (form) form.submit();
        });

        // Clicar no fundo escuro (fora da caixa) também cancela
        caixa.addEventListener('click', function (evento) {
            if (evento.target === caixa) caixa.close();
        });

        // Ao fechar (Cancelar, Esc ou fundo), esquece o formulário pendente
        caixa.addEventListener('close', function () {
            formPendente = null;
        });
    }

    /** Abre a caixa com os textos do formulário. */
    function perguntar(form) {
        if (!caixa) criarCaixa();

        formPendente = form;

        // textContent (e não innerHTML) para o texto nunca virar código HTML
        caixa.querySelector('.confirmacao-titulo').textContent = form.dataset.titulo || 'Confirmar exclusão';
        caixa.querySelector('.confirmacao-texto').textContent  = form.dataset.confirmar;
        caixa.querySelector('[data-acao="confirmar"]').textContent = form.dataset.botao || 'Excluir';

        caixa.showModal();

        // O foco começa em "Cancelar": apertar Enter sem querer não exclui nada
        caixa.querySelector('[data-acao="cancelar"]').focus();
    }

    // Intercepta o envio de qualquer formulário que tenha data-confirmar
    document.addEventListener('submit', function (evento) {
        const form = evento.target;

        if (!form.matches('form[data-confirmar]')) return;

        // Navegador antigo sem <dialog>: usa o confirm() padrão
        if (typeof HTMLDialogElement !== 'function') {
            if (!window.confirm(form.dataset.confirmar)) evento.preventDefault();
            return;
        }

        evento.preventDefault();
        perguntar(form);
    });
})();
