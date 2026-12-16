(function (Drupal) {

    'use strict';

    // The SDK scans the page only once, so attach widgets that are added by AJAX.
    Drupal.behaviors.friendlyCaptchaAttach = {
        attach: function () {
            if (window.frcaptcha) {
                window.frcaptcha.attach();
            }
        },
    };

}(Drupal));
