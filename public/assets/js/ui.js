(function () {
    'use strict';

    // Fachada de compatibilidade: mantém a API pública `UI` usada pelas páginas,
    // combinando os componentes visuais e os utilitários de validação.
    window.UI = Object.assign({}, window.Components || {}, window.Validation || {});
})();
