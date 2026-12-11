
/* TISH-AUTO-BRANCH-V13 */

(() => {
    'use strict';

    const script = document.currentScript;
    const code = script?.dataset.branchCode || 'B01';

    try {
        localStorage.setItem(
            'dahab_customer_branch', code
        );
    } catch (_) {}

    // Keep current branch URL and table QR parameters.
    // Do not redirect to branch selection.

})();
