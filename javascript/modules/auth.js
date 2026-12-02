const postForm = async (url, data) => {
	const response = await fetch(url, {
		method: 'POST',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/x-www-form-urlencoded',
		},
		body: new URLSearchParams(data),
	});

	let payload = null;

	try {
		payload = await response.json();
	} catch {
		throw new Error('Invalid server response');
	}

	return { response, payload };
};

const showFieldError = (input, message) => {
	const field = input.closest('.um-field');
	let error = field?.querySelector('.nitisveta-field-error');

	if (!error && field) {
		error = document.createElement('div');
		error.className = 'um-field-error nitisveta-field-error';
		error.setAttribute('role', 'alert');
		field.appendChild(error);
	}

	if (error) {
		error.textContent = message;
	}

	input.setAttribute('aria-invalid', 'true');
	input.focus();
};

const clearFieldError = (form, input) => {
	input.closest('.um-field')?.querySelector('.um-field-error')?.remove();
	input.removeAttribute('aria-invalid');
	form.querySelector('.um-notice.err')?.remove();
};

const clearFormErrors = (form) => {
	form.querySelectorAll('.um-field-error').forEach((error) => {
		error.remove();
	});
	form.querySelector('.um-notice.err')?.remove();
	form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
		input.removeAttribute('aria-invalid');
	});
};

const initRegistrationForm = (form, config) => {
	const emailInput = form.querySelector('input[name^="user_email-"]');
	const passwordInput = form.querySelector(
		'input[name^="user_password-"]'
	);
	const gdprInput = form.querySelector(
		'input[name="use_gdpr_agreement"]'
	);
	const submitButton = form.querySelector('input[type="submit"]');

	if (!emailInput || !passwordInput || !submitButton) {
		return;
	}

	let isChecking = false;

	const getEmailError = () => {
		const value = emailInput.value.trim();

		if (!value) {
			return 'Укажите e-mail.';
		}

		if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
			return 'Введите корректный e-mail.';
		}

		return '';
	};

	const getPasswordError = () => {
		const value = passwordInput.value;
		const email = emailInput.value.trim().toLowerCase();

		if (value.length < 8 || value.length > 30) {
			return 'Пароль должен содержать от 8 до 30 символов.';
		}

		if (
			!/\p{Lu}/u.test(value) ||
			!/\p{Ll}/u.test(value) ||
			!/\p{N}/u.test(value)
		) {
			return 'Пароль должен содержать заглавную и строчную буквы и хотя бы одну цифру.';
		}

		if (email && email.includes(value.toLowerCase())) {
			return 'Пароль не должен содержать ваш e-mail.';
		}

		if (value.includes('\\')) {
			return 'Пароль не должен содержать обратную косую черту.';
		}

		return '';
	};

	const checkEmailAvailability = async (email) => {
		const { response, payload } = await postForm(config.ajaxUrl, {
			action: 'nitisveta_check_registration_email',
			nonce: config.emailNonce,
			email,
		});

		if (!response.ok || !payload?.success) {
			throw new Error('Email check failed');
		}

		return Boolean(payload.data?.available);
	};

	const handleSubmit = async (event) => {
		event.preventDefault();
		event.stopImmediatePropagation();

		if (isChecking) {
			return;
		}

		clearFormErrors(form);

		const emailError = getEmailError();
		if (emailError) {
			showFieldError(emailInput, emailError);
			return;
		}

		const passwordError = getPasswordError();
		if (passwordError) {
			showFieldError(passwordInput, passwordError);
			return;
		}

		if (gdprInput && !gdprInput.checked) {
			showFieldError(
				gdprInput,
				'Подтвердите согласие на обработку персональных данных.'
			);
			return;
		}

		isChecking = true;
		const originalText = submitButton.value;
		submitButton.disabled = true;
		submitButton.value = 'Проверяем...';

		try {
			const available = await checkEmailAvailability(
				emailInput.value.trim()
			);

			if (!available) {
				showFieldError(
					emailInput,
					'Этот e-mail уже зарегистрирован. Войдите в аккаунт или восстановите пароль.'
				);
				return;
			}

			HTMLFormElement.prototype.submit.call(form);
		} catch {
			showFieldError(
				emailInput,
				'Не удалось проверить e-mail. Попробуйте ещё раз.'
			);
		} finally {
			isChecking = false;
			if (document.contains(form)) {
				submitButton.disabled = false;
				submitButton.value = originalText;
			}
		}
	};

	form.addEventListener('submit', handleSubmit, true);
	submitButton.addEventListener('click', handleSubmit, true);
	emailInput.addEventListener('input', () => clearFieldError(form, emailInput));
	passwordInput.addEventListener('input', () =>
		clearFieldError(form, passwordInput)
	);
	gdprInput?.addEventListener('change', () =>
		clearFieldError(form, gdprInput)
	);
};

const initLoginForm = (form, config) => {
	const loginInput = form.querySelector('input[name^="username-"]');
	const passwordInput = form.querySelector(
		'input[name^="user_password-"]'
	);
	const submitButton = form.querySelector('input[type="submit"]');

	if (!loginInput || !passwordInput || !submitButton) {
		return;
	}

	let isLoggingIn = false;

	const handleSubmit = async (event) => {
		event.preventDefault();
		event.stopImmediatePropagation();

		if (isLoggingIn) {
			return;
		}

		clearFormErrors(form);

		if (!loginInput.value.trim()) {
			showFieldError(loginInput, 'Введите e-mail.');
			return;
		}

		if (!passwordInput.value) {
			showFieldError(passwordInput, 'Введите пароль.');
			return;
		}

		isLoggingIn = true;
		const originalText = submitButton.value;
		submitButton.disabled = true;
		submitButton.value = 'Входим...';

		try {
			const { response, payload } = await postForm(config.ajaxUrl, {
				action: 'nitisveta_ajax_login',
				nonce: config.nonce,
				login: loginInput.value.trim(),
				password: passwordInput.value,
				rememberme: form.querySelector('input[name="rememberme"]')
					?.checked
					? '1'
					: '0',
			});

			if (!response.ok || !payload?.success) {
				showFieldError(
					passwordInput,
					payload?.data?.message || 'Неверный e-mail или пароль.'
				);
				return;
			}

			window.location.assign(payload.data.redirect);
		} catch {
			showFieldError(
				passwordInput,
				'Не удалось выполнить вход. Попробуйте ещё раз.'
			);
		} finally {
			isLoggingIn = false;
			if (document.contains(form)) {
				submitButton.disabled = false;
				submitButton.value = originalText;
			}
		}
	};

	form.addEventListener('submit', handleSubmit, true);
	submitButton.addEventListener('click', handleSubmit, true);
	loginInput.addEventListener('input', () =>
		clearFieldError(form, loginInput)
	);
	passwordInput.addEventListener('input', () =>
		clearFieldError(form, passwordInput)
	);
};

const openPopupWithErrors = () => {
	const popup = document.querySelector('#test-popup');
	const jQuery = window.jQuery;

	if (
		popup?.querySelector('.um-field-error, .um-notice.err') &&
		jQuery?.magnificPopup
	) {
		jQuery.magnificPopup.open({
			items: { src: '#test-popup' },
			type: 'inline',
		});
	}
};

export const initAuthForms = () => {
	const registrationConfig = window.nitisvetaRegistration;
	const loginConfig = window.nitisvetaLogin;

	if (registrationConfig?.ajaxUrl && registrationConfig.emailNonce) {
		document
			.querySelectorAll('.um-register.um-66 form')
			.forEach((form) => initRegistrationForm(form, registrationConfig));
	}

	if (loginConfig?.ajaxUrl && loginConfig.nonce) {
		document
			.querySelectorAll('.um-login.um-67 form')
			.forEach((form) => initLoginForm(form, loginConfig));
	}

	openPopupWithErrors();
};
