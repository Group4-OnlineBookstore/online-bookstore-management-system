const form = document.getElementById('registerForm');
const nameInput = document.getElementById('full_name');
const emailInput = document.getElementById('email');
const passwordInput = document.getElementById('password');
const confirmInput = document.getElementById('confirm_password');

const nameFeedback = document.getElementById('nameFeedback');
const emailFeedback = document.getElementById('emailFeedback');
const confirmFeedback = document.getElementById('confirmFeedback');

let emailStatus = 'idle';
let emailTimer = null;

function setFeedback(el, text, type) {
    el.textContent = text;
    el.className = `auth-feedback ${type}`;
}

function validateName() {
    const val = nameInput.value.trim();
    if (val === '') {
        setFeedback(nameFeedback, 'Full name is required.', 'err');
        return false;
    }
    const ok = /^[A-Za-z]+(?: [A-Za-z]+)*$/.test(val);
    setFeedback(nameFeedback, ok ? 'Valid name.' : 'Alphabets only (no numbers or symbols).', ok ? 'ok' : 'err');
    return ok;
}

function checkEmailAvailability() {
    clearTimeout(emailTimer);
    const email = emailInput.value.trim();

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        emailStatus = 'invalid';
        setFeedback(emailFeedback, 'Enter a valid email address.', 'err');
        return;
    }

    emailStatus = 'checking';
    setFeedback(emailFeedback, 'Checking email availability...', 'info');

    emailTimer = setTimeout(async () => {
        try {
            const res = await fetch(`check_email.php?email=${encodeURIComponent(email)}`);
            const data = await res.json();
            if (data.exists) {
                emailStatus = 'taken';
                setFeedback(emailFeedback, 'This email is already registered.', 'err');
            } else {
                emailStatus = 'available';
                setFeedback(emailFeedback, 'Email is available.', 'ok');
            }
        } catch {
            emailStatus = 'idle';
            setFeedback(emailFeedback, 'Will verify email on submit.', 'info');
        }
    }, 350);
}

function validatePassword() {
    const val = passwordInput.value;
    const rules = {
        'rule-length': val.length >= 6 && val.length <= 8,
        'rule-upper': /[A-Z]/.test(val),
        'rule-num': /[0-9]/.test(val),
        'rule-special': /[^A-Za-z0-9\s]/.test(val),
        'rule-space': val.length > 0 && !/\s/.test(val),
    };

    Object.entries(rules).forEach(([id, passed]) => {
        const li = document.getElementById(id);
        li.className = val.length === 0 ? '' : (passed ? 'pass' : 'fail');
    });

    return Object.values(rules).every(Boolean);
}

function validateConfirm() {
    if (confirmInput.value === '') {
        setFeedback(confirmFeedback, '', '');
        return false;
    }
    const match = confirmInput.value === passwordInput.value;
    setFeedback(confirmFeedback, match ? 'Passwords match.' : 'Passwords do not match.', match ? 'ok' : 'err');
    return match;
}

nameInput.addEventListener('input', validateName);
emailInput.addEventListener('input', checkEmailAvailability);
passwordInput.addEventListener('input', () => {
    validatePassword();
    if (confirmInput.value !== '') validateConfirm();
});
confirmInput.addEventListener('input', validateConfirm);

if (emailInput.value.trim() !== '') {
    checkEmailAvailability();
}

form.addEventListener('submit', (e) => {
    const nameOk = validateName();
    const passOk = validatePassword();
    const matchOk = validateConfirm();
    const emailFormatOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim());

    if (!emailFormatOk) {
        setFeedback(emailFeedback, 'Enter a valid email address.', 'err');
    }

    if (!nameOk || !passOk || !matchOk || !emailFormatOk || emailStatus === 'taken') {
        e.preventDefault();
    }
});
