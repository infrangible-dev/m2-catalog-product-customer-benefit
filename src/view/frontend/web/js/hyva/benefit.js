/**
 * Tells the price block of Hyvä whether the option with the benefit is selected.
 *
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-customer-benefit] input[type="checkbox"]').forEach(function (checkbox) {
        checkbox.addEventListener('change', () => window.dispatchEvent(new CustomEvent('update-custom-option-active', {
            detail: {customOptionId: checkbox.dataset.optionId, active: checkbox.checked}
        })));
    });
}());
