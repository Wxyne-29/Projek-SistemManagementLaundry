window.iwashApi = async function (action, options = {}) {
  const method = options.method || 'GET';
  const headers = { 'Accept': 'application/json' };
  const request = {
    method,
    credentials: 'same-origin',
    headers,
  };
  if (options.data !== undefined) {
    headers['Content-Type'] = 'application/json';
    request.body = JSON.stringify(options.data);
  }

  const query = new URLSearchParams({ action });
  if (options.params) {
    Object.keys(options.params).forEach(function (key) {
      query.set(key, options.params[key]);
    });
  }
  const response = await fetch('api.php?' + query.toString(), request);
  let result;
  try {
    result = await response.json();
  } catch (error) {
    throw new Error('Server mengirim respons yang tidak valid.');
  }

  if (response.status === 401 && options.redirectOnUnauthorized !== false) {
    window.location.href = 'login.html';
    throw new Error('Sesi berakhir. Silakan masuk kembali.');
  }
  if (!response.ok || !result.ok) {
    const error = new Error(result.error || 'Permintaan gagal.');
    error.code = result.code || '';
    error.status = response.status;
    throw error;
  }
  return result.data;
};

window.iwashEscape = function (value) {
  return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
    return {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    }[character];
  });
};

const appNavigation = document.querySelector('nav[aria-label="Menu utama"]');
if (appNavigation) {
  const ownerPages = ['dashboard.html', 'laporanowner.html', 'pelanggan.html', 'layanan.html'];
  const page = window.location.pathname.split('/').pop().toLowerCase();
  window.iwashApi('me').then(function (user) {
    const isOwner = user.role === 'owner';
    if (!isOwner && user.role !== 'admin_kasir') {
      window.location.replace('login.html');
      return;
    }
    const allowedPages = isOwner ? ownerPages : [
      'dashboard.html', 'transaksi.html', 'status_cucian.html',
      'pelanggan.html', 'layanan.html', 'detailtransaksi.html',
    ];

    appNavigation.querySelectorAll('a').forEach(function (link) {
      const target = link.getAttribute('href').split(/[?#]/)[0].toLowerCase();
      link.hidden = !allowedPages.includes(target);
      link.style.display = link.hidden ? 'none' : '';
    });

    if (!allowedPages.includes(page)) {
      window.location.replace(isOwner ? 'laporanowner.html' : 'dashboard.html');
    }
  }).catch(function (error) {
    if (error.status !== 401) {
      window.alert('Hak akses halaman gagal dimuat: ' + error.message);
    }
  });
}

document.querySelectorAll('[data-iwash-logout]').forEach(function (button) {
  button.addEventListener('click', async function () {
    button.disabled = true;
    try {
      await window.iwashApi('logout', { method: 'POST', redirectOnUnauthorized: false });
      window.location.replace('login.html');
    } catch (error) {
      button.disabled = false;
      window.alert(error.message);
    }
  });
});
