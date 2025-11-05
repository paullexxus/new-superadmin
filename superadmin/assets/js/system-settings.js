
function saveCommissionSettings() {
    const rate = document.getElementById('commission-rate').value;
    const currency = document.getElementById('currency').value;
    alert(`Commission settings saved!\nRate: ${rate}%\nCurrency: ${currency}`);
}

function saveRegionalSettings() {
    const language = document.getElementById('language').value;
    const timezone = document.getElementById('timezone').value;
    alert(`Regional settings saved!\nLanguage: ${language}\nTimezone: ${timezone}`);
}

function saveSecuritySettings() {
    const twoFactor = document.getElementById('2fa').checked;
    const emailVerify = document.getElementById('email-verify').checked;
    const autoLogout = document.getElementById('auto-logout').checked;
    alert(`Security settings saved!\n2FA: ${twoFactor}\nEmail Verify: ${emailVerify}\nAuto Logout: ${autoLogout}`);
}

function saveNotificationSettings() {
    const emailNotif = document.getElementById('email-notifications').checked;
    const pushNotif = document.getElementById('push-notifications').checked;
    const smsNotif = document.getElementById('sms-notifications').checked;
    alert(`Notification settings saved!\nEmail: ${emailNotif}\nPush: ${pushNotif}\nSMS: ${smsNotif}`);
}
