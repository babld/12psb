/**
 * Форма заявки: проверяет поля и отправляет их в AjaxFeedbackController.
 * Адрес берётся из action формы, CSRF-токен лежит в скрытом поле (Html::beginForm).
 */
(function( $ ){
    $.fn.staFeedback = function() {
        return this.each(function () {
            var $form = $(this);
            var $submit = $form.find("input[name='submit']");

            function onSuccess(response) {
                var target = response.post && response.post.target;

                if (target && window.yaCounter24717443) {
                    window.yaCounter24717443.reachGoal(target);
                }

                $form.closest('.form-wrapper').html("<div class='thankyou-bot'>Спасибо за заказ. <br/><span>Мы свяжемся с Вами в ближайшее время</span></div>");
            }

            function onFail(xhr) {
                var errors = xhr.responseJSON && xhr.responseJSON.errors;
                var text = errors
                    ? $.map(errors, function (error) { return error; }).join(' ')
                    : 'Не удалось отправить заявку. Позвоните нам, пожалуйста.';

                $submit.prop('disabled', false);
                $form.find('.form-error').remove();
                $('<div class="form-error error"></div>').text(text).insertBefore($submit);
            }

            $form.validate({
                rules: {
                    name: { required: true },
                    phone: { required: true },
                    email: { required: true, email: true }
                },
                messages: {
                    name: { required: 'Представьтесь пожалуйста' },
                    phone: { required: 'Введите телефон' },
                    email: {
                        required: 'Введите email',
                        email: 'Email введен не корректно'
                    }
                },
                errorPlacement: function (error, element) {
                    error.insertBefore(element);
                },
                submitHandler: function () {
                    $submit.prop('disabled', true);
                    $.post($form.attr('action'), $form.serialize()).done(onSuccess).fail(onFail);

                    return false;
                }
            });
        });
    };
})(jQuery);
