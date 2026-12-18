(() => {
  'use strict';

  const PAGE = document.body.dataset.page || 'index';

  // مسارات Laravel المؤكدة
  const PAGE_URLS = {
    index: '/admin/dashboard',
    users: '/admin/users',
    verification: '/admin/verification',
    stations: '/admin/stations',
    cars: '/admin/cars',
    facilities: '/admin/facilities',
    operations: '/admin/bookings',
    ratings: '/admin/ratings',
    notifications: '/admin/notifications'
  };

  const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.content || '';

  const $ = (selector, root = document) => root.querySelector(selector);

  const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[ch]));

  // التخزين المحلي المؤقت
  const storageKey = key => `evyemen_admin_final_${key}`;

  const readRows = key => {
    try {
      const value = localStorage.getItem(storageKey(key));
      return value ? JSON.parse(value) : [];
    } catch {
      return [];
    }
  };

  const saveRows = (key, rows) => {
    try {
      localStorage.setItem(storageKey(key), JSON.stringify(rows));
    } catch { }
  };

  // القائمة الجانبية
  const menu = [
    {
      label: 'الرئيسية',
      items: [
        ['index', 'لوحة المعلومات', 'bi-grid-1x2-fill']
      ]
    },
    {
      label: 'إدارة الحسابات',
      items: [
        ['users', 'المستخدمون', 'bi-people'],
        ['verification', 'طلبات التوثيق', 'bi-patch-check']
      ]
    },
    {
      label: 'مراجعة بيانات الخدمات',
      items: [
        ['stations', 'محطات الشحن والشواحن', 'bi-ev-station'],
        ['cars', 'سيارات الوكلاء والمعارض', 'bi-car-front'],
        ['facilities', 'مقدمو الخدمات والورش', 'bi-tools']
      ]
    },
    {
      label: 'متابعة العمليات',
      items: [
        ['operations', 'الحجوزات والمدفوعات', 'bi-calendar2-check']
      ]
    },
    {
      label: 'جودة المحتوى والتواصل',
      items: [
        ['ratings', 'التقييمات والتعليقات', 'bi-star'],
        ['notifications', 'إدارة الإشعارات', 'bi-bell']
      ]
    }
  ];

  const titles = {
    index: [
      'لوحة المعلومات',
      'ملخص إدارة منصة السيارات الكهربائية في اليمن'
    ],
    users: [
      'المستخدمون',
      'عرض حسابات مستخدمي المنصة وإدارة بياناتها'
    ],
    verification: [
      'طلبات التوثيق',
      'مراجعة طلبات التوثيق والمستندات واتخاذ القرار'
    ],
    stations: [
      'محطات الشحن والشواحن',
      'مراجعة بيانات المحطات ومواقعها والشواحن التابعة لها'
    ],
    cars: [
      'سيارات الوكلاء والمعارض',
      'مراجعة بيانات السيارات ومواصفاتها والجهات العارضة'
    ],
    facilities: [
      'مقدمو الخدمات والورش',
      'مراجعة الورش ومتاجر قطع الغيار وبيانات مقدمي الخدمات'
    ],
    operations: [
      'الحجوزات والمدفوعات',
      'متابعة الحجوزات ونتائج دفع العربون'
    ],
    ratings: [
      'التقييمات والتعليقات',
      'متابعة تقييمات العملاء والمحتوى المنشور'
    ],
    notifications: [
      'إدارة الإشعارات',
      'إنشاء الإشعارات وتحديد الفئات المستلمة'
    ]
  };

  const badge = status => {
    const value = String(status || '');
    let color = 'st-muted';

    if (/مقبول|معتمد|نشط|مكتمل|مؤكد|مدفوع|منشور/.test(value)) {
      color = 'st-approved';
    } else if (/مراجعة|انتظار|معلق|بانتظار|غير مدفوع|يحتاج/.test(value)) {
      color = 'st-pending';
    } else if (/مرفوض|موقوف|ملغي|فشل|غير مناسب/.test(value)) {
      color = 'st-rejected';
    } else if (/متاح|معلومات/.test(value)) {
      color = 'st-info';
    }

    return `<span class="ev-status ${color}">${esc(value || '—')}</span>`;
  };

  const initials = name =>
    String(name || '')
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map(part => part[0] || '')
      .join('');

  const countLabel = rows =>
    rows.length ? rows.length.toLocaleString('ar') : '—';

  const countBy = (rows, predicate) =>
    rows.filter(predicate).length;

  // إعدادات الجداول
  const configs = {
    users: {
      key: 'users',
      entity: 'مستخدم',
      add: true,
      search: 'ابحثي بالاسم أو البريد أو رقم الهاتف',
      filters: [
        {
          key: 'type',
          label: 'كل أنواع الحسابات',
          options: [
            'عميل',
            'مالك محطة',
            'وكيل سيارات',
            'مقدم خدمة',
            'مدير النظام'
          ]
        },
        {
          key: 'status',
          label: 'كل الحالات',
          options: [
            'نشط',
            'بانتظار التوثيق',
            'موقوف'
          ]
        }
      ],
      columns: [
        ['id', 'رقم الحساب'],
        ['name', 'المستخدم'],
        ['type', 'نوع الحساب'],
        ['phone', 'رقم الهاتف'],
        ['email', 'البريد الإلكتروني'],
        ['status', 'حالة الحساب'],
        ['verified', 'حالة التوثيق']
      ],
      fields: [
        ['name', 'اسم المستخدم', 'text', true],
        ['email', 'البريد الإلكتروني', 'email', true],
        ['phone', 'رقم الهاتف', 'text', true],
        [
          'type',
          'نوع الحساب',
          'select',
          true,
          ['عميل', 'مالك محطة', 'وكيل سيارات', 'مقدم خدمة', 'مدير النظام']
        ],
        [
          'status',
          'حالة الحساب',
          'select',
          true,
          ['نشط', 'بانتظار التوثيق', 'موقوف']
        ]
      ]
    },

    verification: {
      key: 'verification',
      entity: 'طلب توثيق',
      add: false,
      search: 'ابحثي باسم مقدم الطلب أو البريد أو رقم الطلب',
      filters: [
        {
          key: 'type',
          label: 'كل أنواع الحسابات',
          options: ['مالك محطة', 'وكيل سيارات', 'مقدم خدمة']
        },
        {
          key: 'request_status',
          label: 'كل حالات الطلبات',
          options: ['قيد المراجعة', 'مقبول', 'مرفوض']
        }
      ],
      columns: [
        ['id', 'رقم الطلب'],
        ['name', 'مقدم الطلب'],
        ['type', 'نوع الحساب'],
        ['date', 'تاريخ التقديم'],
        ['request_status', 'حالة الطلب'],
        ['email', 'البريد الإلكتروني'],
        ['phone', 'رقم الهاتف']
      ],
      fields: []
    },

    stations: {
      key: 'stations',
      entity: 'محطة',
      add: false,
      search: 'ابحثي باسم المحطة أو المالك أو العنوان',
      filters: [
        {
          key: 'status',
          label: 'كل الحالات',
          options: ['قيد المراجعة', 'معتمدة', 'مرفوضة']
        }
      ],
      columns: [
        ['id', 'رقم المحطة'],
        ['name', 'المحطة'],
        ['owner', 'مالك المحطة'],
        ['address', 'العنوان'],
        ['chargers', 'عدد الشواحن'],
        ['connector', 'أنواع الموصلات'],
        ['hours', 'ساعات العمل'],
        ['status', 'حالة المراجعة']
      ],
      fields: []
    },

    cars: {
      key: 'cars',
      entity: 'سيارة',
      add: false,
      search: 'ابحثي بالموديل أو الوكيل أو الشركة المصنّعة',
      filters: [
        {
          key: 'status',
          label: 'كل الحالات',
          options: ['قيد المراجعة', 'معتمدة', 'مرفوضة']
        }
      ],
      columns: [
        ['id', 'رقم السيارة'],
        ['dealer', 'الوكيل'],
        ['showroom', 'المعرض'],
        ['model', 'الموديل'],
        ['manufacturer', 'الشركة المصنّعة'],
        ['year', 'سنة الصنع'],
        ['battery', 'سعة البطارية'],
        ['connector', 'نوع الموصل'],
        ['price', 'السعر'],
        ['status', 'حالة المراجعة']
      ],
      fields: []
    },

    facilities: {
      key: 'facilities',
      entity: 'مرفق خدمة',
      add: false,
      search: 'ابحثي باسم مقدم الخدمة أو الورشة أو المتجر',
      filters: [
        {
          key: 'type',
          label: 'كل أنواع الخدمات',
          options: ['ورشة صيانة', 'متجر قطع غيار']
        },
        {
          key: 'status',
          label: 'كل الحالات',
          options: ['قيد المراجعة', 'معتمدة', 'مرفوضة']
        }
      ],
      columns: [
        ['id', 'رقم السجل'],
        ['provider', 'مقدم الخدمة'],
        ['type', 'نوع الخدمة'],
        ['name', 'اسم المرفق'],
        ['address', 'العنوان'],
        ['location', 'الموقع الجغرافي'],
        ['status', 'حالة المراجعة']
      ],
      fields: []
    },

    operations: {
      key: 'operations',
      entity: 'عملية',
      add: false,
      readonly: true,
      search: 'ابحثي برقم الحجز أو اسم العميل أو السيارة',
      filters: [
        {
          key: 'payment',
          label: 'كل حالات الدفع',
          options: ['مكتملة', 'بانتظار الدفع', 'فشل']
        },
        {
          key: 'booking',
          label: 'كل حالات الحجز',
          options: ['مؤكد', 'بانتظار دفع العربون', 'غير مؤكد']
        }
      ],
      columns: [
        ['id', 'رقم الحجز'],
        ['customer', 'العميل'],
        ['car', 'السيارة'],
        ['date', 'تاريخ الحجز'],
        ['deposit', 'العربون'],
        ['payment', 'حالة الدفع'],
        ['booking', 'حالة الحجز']
      ],
      fields: []
    },

    ratings: {
      key: 'ratings',
      entity: 'تقييم',
      add: false,
      search: 'ابحثي باسم العميل أو الجهة أو نص التعليق',
      filters: [
        {
          key: 'type',
          label: 'كل أنواع التقييمات',
          options: ['محطة', 'سيارة', 'مقدم خدمة']
        },
        {
          key: 'status',
          label: 'كل الحالات',
          options: ['منشور', 'يحتاج مراجعة']
        }
      ],
      columns: [
        ['id', 'رقم التقييم'],
        ['customer', 'العميل'],
        ['type', 'نوع التقييم'],
        ['target', 'الجهة المستهدفة'],
        ['stars', 'التقييم'],
        ['date', 'التاريخ'],
        ['comment', 'التعليق'],
        ['status', 'الحالة']
      ],
      fields: []
    },

    notifications: {
      key: 'notifications',
      entity: 'إشعار',
      add: true,
      search: 'ابحثي بعنوان الإشعار أو نوعه',
      filters: [
        {
          key: 'type',
          label: 'كل أنواع الإشعارات',
          options: ['توثيق', 'خدمات', 'حجوزات', 'عام']
        }
      ],
      columns: [
        ['id', 'رقم الإشعار'],
        ['title', 'العنوان'],
        ['type', 'النوع'],
        ['audience', 'الفئة المستهدفة'],
        ['content', 'المحتوى'],
        ['recipients', 'عدد المستلمين'],
        ['time', 'وقت الإرسال']
      ],
      fields: [
        ['title', 'عنوان الإشعار', 'text', true],
        [
          'type',
          'نوع الإشعار',
          'select',
          true,
          ['توثيق', 'خدمات', 'حجوزات', 'عام']
        ],
        [
          'audience',
          'الفئة المستهدفة',
          'select',
          true,
          [
            'جميع المستخدمين',
            'العملاء',
            'ملاك المحطات',
            'وكلاء السيارات',
            'مقدمو الخدمات'
          ]
        ],
        ['content', 'محتوى الإشعار', 'textarea', true]
      ]
    }
  };

  // إنشاء هيكل لوحة التحكم
  function appShell(active) {
    const nav = menu.map(group =>
      `<li class="nav-header">${group.label}</li>
      ${group.items.map(([slug, label, icon]) =>
        `<li class="nav-item">
          <a href="${PAGE_URLS[slug] || '#'}"
             class="nav-link ${active === slug ? 'active' : ''}"
             ${active === slug ? 'aria-current="page"' : ''}>
            <i class="nav-icon bi ${icon}"></i>
            <p>${label}</p>
          </a>
        </li>`
      ).join('')}`
    ).join('');

    return `
    <div class="app-wrapper">

      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid px-1">

          <ul class="navbar-nav align-items-center">
            <li class="nav-item">
              <a class="nav-link ev-top-icon"
                 data-lte-toggle="sidebar"
                 href="#"
                 role="button"
                 aria-label="فتح أو إغلاق القائمة">
                <i class="bi bi-list"></i>
              </a>
            </li>

            <li class="nav-item">
              <div class="ev-header-brand">
                <span class="ev-brand-mark">
                  <img src="/admin/images/ev-yemen-app-icon.png" alt="شعار EV Yemen">
                </span>
                <span>
                  <strong>EV Yemen</strong>
                  <small>لوحة التحكم</small>
                </span>
              </div>
            </li>
          </ul>

          <ul class="navbar-nav me-auto align-items-center gap-1">

            <li class="nav-item">
              <a class="nav-link ev-top-icon"
                 href="/admin/notifications"
                 title="الإشعارات"
                 aria-label="الإشعارات">
                <i class="bi bi-bell"></i>
              </a>
            </li>

            <li class="nav-item dropdown">
              <a class="ev-profile"
                 href="#"
                 data-bs-toggle="dropdown"
                 aria-expanded="false">
                <span class="ev-avatar">م</span>
                <span class="d-none d-sm-block">
                  <strong>مدير النظام</strong>
                  <small>حساب الإدارة</small>
                </span>
                <i class="bi bi-chevron-down small"></i>
              </a>

              <div class="dropdown-menu dropdown-menu-end p-2">

                <div class="px-2 py-2">
                  <strong class="d-block">مدير النظام</strong>
                  <small class="text-secondary">EV Yemen</small>
                </div>

                <div class="dropdown-divider"></div>

                <form method="POST" action="/logout">
                  <input type="hidden"
                         name="_token"
                         value="${esc(csrfToken())}">

                  <button class="dropdown-item rounded-2"
                          type="submit">
                    <i class="bi bi-box-arrow-right ms-2"></i>
                    تسجيل الخروج
                  </button>
                </form>

              </div>
            </li>
          </ul>

        </div>
      </nav>

      <aside class="app-sidebar" data-bs-theme="dark">

        <div class="sidebar-brand ev-brand-area">
          <span class="ev-brand-mark">
            <img src="/admin/images/ev-yemen-app-icon.png" alt="شعار EV Yemen">
          </span>
          <span>
            <strong>EV Yemen</strong>
            <small>منصة السيارات الكهربائية في اليمن</small>
          </span>
        </div>

        <div class="sidebar-wrapper">

          <div class="ev-sidebar-profile">
            <span class="ev-avatar">م</span>
            <span>
              <strong>مدير النظام</strong>
              <small>إدارة النظام</small>
            </span>
          </div>

          <nav class="mt-1">
            <ul class="nav sidebar-menu flex-column"
                data-lte-toggle="treeview"
                role="menu">
              ${nav}
            </ul>
          </nav>

          <div class="ev-sidebar-bottom">
            <span class="ev-online-dot"></span>
            <span>إدارة منصة EV Yemen</span>
          </div>

        </div>
      </aside>

      <main class="app-main">

        <div class="app-content-header">
          <div class="container-fluid">
            <div class="row align-items-center g-2">

              <div class="col-md-7">
                <h1 class="ev-page-title" id="pageTitle"></h1>
                <p class="ev-page-subtitle" id="pageSubtitle"></p>
              </div>

              <div class="col-md-5">
                <ol class="breadcrumb float-md-end">
                  <li class="breadcrumb-item">
                    <a href="/admin/dashboard">الرئيسية</a>
                  </li>
                  <li class="breadcrumb-item active"
                      id="breadcrumbCurrent"></li>
                </ol>
              </div>

            </div>
          </div>
        </div>

        <div class="app-content">
          <div class="container-fluid">
            <div id="pageContent"></div>
          </div>
        </div>

      </main>

      <footer class="app-footer ev-footer">
        <span>© ${new Date().getFullYear()} EV Yemen</span>
        <span>جميع الحقوق محفوظة</span>
        <span>منصة السيارات الكهربائية في اليمن</span>
      </footer>

    </div>

    <div class="toast-container position-fixed bottom-0 start-0 p-3"
         id="toastArea"></div>

    <div class="modal fade"
         id="mainModal"
         tabindex="-1"
         aria-hidden="true">

      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

          <div class="modal-header">
            <h5 class="modal-title" id="modalTitle">التفاصيل</h5>
            <button type="button"
                    class="btn-close ms-0"
                    data-bs-dismiss="modal"
                    aria-label="إغلاق"></button>
          </div>

          <div class="modal-body" id="modalBody"></div>

          <div class="modal-footer">
            <button type="button"
                    class="btn btn-outline-secondary"
                    data-bs-dismiss="modal">
              إغلاق
            </button>

            <div id="modalActions" class="d-flex gap-2"></div>
          </div>

        </div>
      </div>
    </div>`;
  }

  function notify(message) {
    const area = $('#toastArea');
    if (!area) return;

    const element = document.createElement('div');
    element.className = 'toast ev-toast align-items-center';

    element.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${esc(message)}</div>
        <button type="button"
                class="btn-close btn-close-white me-auto ms-2"
                data-bs-dismiss="toast"
                aria-label="إغلاق"></button>
      </div>`;

    area.appendChild(element);

    const toast = new bootstrap.Toast(element, {
      delay: 2600
    });

    toast.show();

    element.addEventListener('hidden.bs.toast', () => {
      element.remove();
    });
  }

  function openModal(title, body, actions = '') {
    $('#modalTitle').textContent = title;
    $('#modalBody').innerHTML = body;
    $('#modalActions').innerHTML = actions;

    bootstrap.Modal
      .getOrCreateInstance($('#mainModal'))
      .show();
  }

  function emptyState(
    icon = 'bi-inbox',
    title = 'لا توجد بيانات',
    subtitle = 'لا توجد سجلات لعرضها حاليًا.'
  ) {
    return `
      <div class="ev-empty">
        <i class="bi ${icon}"></i>
        <strong>${title}</strong>
        <p>${subtitle}</p>
      </div>`;
  }

  // لوحة المعلومات الرئيسية
  function dashboard() {
    const users = readRows('users');
    const verification = readRows('verification');
    const stations = readRows('stations');
    const cars = readRows('cars');
    const facilities = readRows('facilities');
    const operations = readRows('operations');
    const ratings = readRows('ratings');

    const pendingVerification = countBy(
      verification,
      row => row.request_status === 'قيد المراجعة'
    );

    const pendingServices = [
      stations,
      cars,
      facilities
    ].reduce(
      (sum, rows) =>
        sum + countBy(rows, row => row.status === 'قيد المراجعة'),
      0
    );

    const confirmedBookings = countBy(
      operations,
      row => row.booking === 'مؤكد'
    );

    const completedPayments = countBy(
      operations,
      row => row.payment === 'مكتملة'
    );

    const pendingRatings = countBy(
      ratings,
      row => row.status === 'يحتاج مراجعة'
    );

    const metrics = [
      [
        'bi-people',
        'إجمالي الحسابات',
        countLabel(users),
        'حسابات مستخدمي المنصة',
        '#e8f6ee',
        '#198754'
      ],
      [
        'bi-patch-check',
        'طلبات التوثيق المعلقة',
        verification.length
          ? pendingVerification.toLocaleString('ar')
          : '—',
        'طلبات بانتظار مراجعة الإدارة',
        '#fff5df',
        '#ac7a25'
      ],
      [
        'bi-clipboard-check',
        'بيانات خدمات قيد المراجعة',
        (stations.length + cars.length + facilities.length)
          ? pendingServices.toLocaleString('ar')
          : '—',
        'محطات وسيارات ومرافق',
        '#e4f6f2',
        '#159b82'
      ],
      [
        'bi-ev-station',
        'محطات الشحن',
        countLabel(stations),
        'المحطات المسجلة في المنصة',
        '#eaf3f8',
        '#397e9d'
      ]
    ];

    const recentRequests = verification
      .filter(row => row.request_status === 'قيد المراجعة')
      .slice(0, 5);

    const reviewGroups = [
      ['bi-ev-station', 'محطات الشحن', stations],
      ['bi-car-front', 'سيارات الوكلاء', cars],
      ['bi-tools', 'الورش ومتاجر قطع الغيار', facilities]
    ];

    $('#pageContent').innerHTML = `

      <div class="row g-3 mb-3">
        ${metrics.map(item => `
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="ev-stat">
              <div class="ev-stat-top">
                <span class="ev-stat-label">${item[1]}</span>
                <span class="ev-stat-icon"
                      style="--stat-bg:${item[4]};--stat-color:${item[5]}">
                  <i class="bi ${item[0]}"></i>
                </span>
              </div>
              <div class="ev-stat-value">${item[2]}</div>
              <div class="ev-stat-foot">${item[3]}</div>
            </div>
          </div>
        `).join('')}
      </div>

      <div class="row g-3 mb-3">

        <div class="col-xl-8">
          <div class="ev-card h-100">

            <div class="ev-card-head">
              <div>
                <h2 class="ev-section-title">ملخص متابعة الإدارة</h2>
                <p class="ev-section-subtitle">مؤشرات العمليات والخدمات</p>
              </div>
            </div>

            <div class="ev-card-body">
              <div class="row g-3">

                <div class="col-md-4">
                  <div class="ev-mini-kpi">
                    <small>حجوزات مؤكدة</small>
                    <strong>
                      ${operations.length
        ? confirmedBookings.toLocaleString('ar')
        : '—'}
                    </strong>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="ev-mini-kpi">
                    <small>عمليات دفع مكتملة</small>
                    <strong>
                      ${operations.length
        ? completedPayments.toLocaleString('ar')
        : '—'}
                    </strong>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="ev-mini-kpi">
                    <small>تقييمات تحتاج مراجعة</small>
                    <strong>
                      ${ratings.length
        ? pendingRatings.toLocaleString('ar')
        : '—'}
                    </strong>
                  </div>
                </div>

              </div>
            </div>

          </div>
        </div>

        <div class="col-xl-4">
          <div class="ev-card h-100">

            <div class="ev-card-head">
              <div>
                <h2 class="ev-section-title">اختصارات الإدارة</h2>
                <p class="ev-section-subtitle">
                  الوصول السريع إلى المهام الأساسية
                </p>
              </div>
            </div>

            <div class="ev-card-body d-grid gap-2">

              ${[
        ['verification', 'مراجعة طلبات التوثيق', 'bi-patch-check'],
        ['stations', 'مراجعة محطات الشحن', 'bi-ev-station'],
        ['cars', 'مراجعة سيارات الوكلاء', 'bi-car-front'],
        ['ratings', 'متابعة التقييمات', 'bi-star']
      ].map(item => `
                <a class="btn btn-outline-ev text-start"
                   href="${PAGE_URLS[item[0]]}">
                  <i class="bi ${item[2]} ms-2"></i>
                  ${item[1]}
                  <i class="bi bi-arrow-left me-auto float-start"></i>
                </a>
              `).join('')}

            </div>
          </div>
        </div>

      </div>

      <div class="row g-3">

        <div class="col-xl-7">
          <div class="ev-card h-100">

            <div class="ev-card-head">
              <div>
                <h2 class="ev-section-title">طلبات التوثيق الأخيرة</h2>
                <p class="ev-section-subtitle">
                  الحسابات التجارية المرسلة للمراجعة
                </p>
              </div>

              <a class="btn btn-sm btn-outline-ev"
                 href="/admin/verification">
                عرض الكل
              </a>
            </div>

            <div class="table-responsive">
              <table class="table ev-table">
                <thead>
                  <tr>
                    <th>مقدم الطلب</th>
                    <th>نوع الحساب</th>
                    <th>تاريخ التقديم</th>
                    <th>الحالة</th>
                  </tr>
                </thead>

                <tbody>
                  ${recentRequests.length
        ? recentRequests.map(row => `
                      <tr>
                        <td>
                          <span class="ev-primary-text">
                            ${esc(row.name)}
                          </span>
                          <span class="ev-secondary-text">
                            ${esc(row.id)}
                          </span>
                        </td>
                        <td>${esc(row.type || '—')}</td>
                        <td>${esc(row.date || '—')}</td>
                        <td>${badge(row.request_status)}</td>
                      </tr>
                    `).join('')
        : `
                      <tr>
                        <td colspan="4">
                          ${emptyState(
          'bi-file-earmark-check',
          'لا توجد طلبات توثيق معلقة',
          'ستظهر الطلبات الجديدة هنا.'
        )}
                        </td>
                      </tr>
                    `}
                </tbody>
              </table>
            </div>

          </div>
        </div>

        <div class="col-xl-5">
          <div class="ev-card h-100">

            <div class="ev-card-head">
              <div>
                <h2 class="ev-section-title">مراجعة بيانات الخدمات</h2>
                <p class="ev-section-subtitle">
                  متابعة البيانات المقدمة للنظام
                </p>
              </div>

              <a class="btn btn-sm btn-outline-ev"
                 href="/admin/stations">
                عرض الخدمات
              </a>
            </div>

            <div class="ev-card-body">
              <div class="ev-timeline">

                ${reviewGroups.map(([icon, label, rows]) => {
          const amount = countBy(
            rows,
            row => row.status === 'قيد المراجعة'
          );

          return `
                    <div class="ev-timeline-item">
                      <span class="ev-timeline-icon">
                        <i class="bi ${icon}"></i>
                      </span>

                      <span>
                        <strong>${label}</strong>
                        <small>مراجعة البيانات والتفاصيل</small>
                      </span>

                      <span class="me-auto">
                        ${badge(
            rows.length
              ? `${amount.toLocaleString('ar')} قيد المراجعة`
              : '—'
          )}
                      </span>
                    </div>
                  `;
        }).join('')}

              </div>
            </div>

          </div>
        </div>

      </div>
    `;
  }

  // عرض صفحات الجداول
  function renderTablePage() {
    const config = configs[PAGE];
    const rows = readRows(config.key);

    let current = rows.slice();
    let page = 1;
    let perPage = 7;

    const filters = config.filters.map(filter => `
      <select class="form-select form-select-sm ev-filter"
              data-filter="${filter.key}"
              aria-label="${filter.label}">

        <option value="">${filter.label}</option>

        ${filter.options.map(option => `
          <option>${option}</option>
        `).join('')}

      </select>
    `).join('');

    const addButton = config.add
      ? `
        <button class="btn btn-ev" id="addBtn">
          <i class="bi bi-plus-lg ms-1"></i>
          ${config.key === 'notifications'
        ? 'إنشاء إشعار'
        : 'إضافة مستخدم'}
        </button>
      `
      : '';

    $('#pageContent').innerHTML = `

      <div class="ev-card">

        <div class="ev-toolbar">

          <div class="ev-toolbar-start">

            <div class="input-group input-group-sm ev-search">
              <span class="input-group-text">
                <i class="bi bi-search"></i>
              </span>

              <input class="form-control"
                     id="tableSearch"
                     placeholder="${config.search}">
            </div>

            ${filters}

          </div>

          <div class="ev-toolbar-end">

            ${addButton}

            <button class="btn btn-outline-ev" id="exportBtn">
              <i class="bi bi-download ms-1"></i>
              تصدير CSV
            </button>

          </div>
        </div>

        <div class="table-responsive">

          <table class="table ev-table table-hover">

            <thead>
              <tr>
                ${config.columns.map(column => `
                  <th>${column[1]}</th>
                `).join('')}

                <th>الإجراءات</th>
              </tr>
            </thead>

            <tbody id="tableBody"></tbody>

          </table>

        </div>

        <div class="ev-pagination">

          <span id="rowCount"></span>

          <div class="d-flex align-items-center gap-2">

            <label for="perPage" class="small">عدد الصفوف</label>

            <select id="perPage" class="form-select form-select-sm">
              <option>7</option>
              <option>10</option>
              <option>20</option>
            </select>

            <div id="pageButtons" class="ev-page-buttons"></div>

          </div>
        </div>

      </div>
    `;

    function cellValue(row, key) {
      const value = row[key] ?? '—';

      if ([
        'status',
        'verified',
        'payment',
        'booking',
        'request_status'
      ].includes(key)) {
        return badge(value);
      }

      if ([
        'name',
        'customer',
        'dealer',
        'provider'
      ].includes(key)) {
        return `
          <span class="ev-table-person">
            <span class="ev-mini-avatar">
              ${esc(initials(value))}
            </span>
            <span>
              <span class="ev-primary-text">${esc(value)}</span>
            </span>
          </span>
        `;
      }

      if (key === 'stars') {
        return `
          <span class="text-warning">
            ${'★'.repeat(Math.max(0, Math.min(5, Number(value) || 0)))}
          </span>
          <small class="text-secondary">(${esc(value)}/5)</small>
        `;
      }

      if (key === 'price' || key === 'deposit') {
        return `${esc(value)} <small class="text-secondary">دولار</small>`;
      }

      return esc(value);
    }

    function actionButtons(key, row) {
      let buttons = `
        <button class="ev-action"
                data-action="view"
                data-id="${esc(row.id)}"
                title="عرض التفاصيل"
                aria-label="عرض التفاصيل">
          <i class="bi bi-eye"></i>
        </button>
      `;

      if (key === 'verification') {
        buttons += `
          <button class="ev-action"
                  data-action="approve"
                  data-id="${esc(row.id)}"
                  title="قبول الطلب"
                  aria-label="قبول الطلب">
            <i class="bi bi-check-lg"></i>
          </button>

          <button class="ev-action danger"
                  data-action="reject"
                  data-id="${esc(row.id)}"
                  title="رفض الطلب"
                  aria-label="رفض الطلب">
            <i class="bi bi-x-lg"></i>
          </button>
        `;
      }

      if (['stations', 'cars', 'facilities'].includes(key)) {
        buttons += `
          <button class="ev-action"
                  data-action="review"
                  data-id="${esc(row.id)}"
                  title="تحديث نتيجة المراجعة"
                  aria-label="تحديث نتيجة المراجعة">
            <i class="bi bi-clipboard-check"></i>
          </button>
        `;
      }

      if (key === 'ratings') {
        buttons += `
          <button class="ev-action danger"
                  data-action="remove-rating"
                  data-id="${esc(row.id)}"
                  title="حذف التقييم"
                  aria-label="حذف التقييم">
            <i class="bi bi-trash"></i>
          </button>
        `;
      }

      if (key === 'users') {
        buttons += `
          <button class="ev-action"
                  data-action="edit"
                  data-id="${esc(row.id)}"
                  title="تعديل البيانات"
                  aria-label="تعديل البيانات">
            <i class="bi bi-pencil"></i>
          </button>
        `;
      }

      return `<div class="ev-actions">${buttons}</div>`;
    }

    function draw() {
      let filtered = rows.slice();

      const query = $('#tableSearch').value.trim().toLowerCase();

      if (query) {
        filtered = filtered.filter(row =>
          Object.values(row).some(value =>
            String(value).toLowerCase().includes(query)
          )
        );
      }

      document.querySelectorAll('.ev-filter').forEach(filter => {
        if (filter.value) {
          filtered = filtered.filter(
            row => String(row[filter.dataset.filter]) === filter.value
          );
        }
      });

      current = filtered;

      const pages = Math.max(
        1,
        Math.ceil(filtered.length / perPage)
      );

      page = Math.min(page, pages);

      const slice = filtered.slice(
        (page - 1) * perPage,
        page * perPage
      );

      $('#tableBody').innerHTML = slice.length
        ? slice.map(row => `
            <tr>
              ${config.columns.map(column => `
                <td>${cellValue(row, column[0])}</td>
              `).join('')}

              <td>${actionButtons(config.key, row)}</td>
            </tr>
          `).join('')
        : `
          <tr>
            <td colspan="${config.columns.length + 1}">
              ${emptyState(
          'bi-inbox',
          query || document.querySelector('.ev-filter')?.value
            ? 'لا توجد نتائج مطابقة'
            : 'لا توجد بيانات',
          query || document.querySelector('.ev-filter')?.value
            ? 'غيّري كلمات البحث أو عوامل التصفية.'
            : 'لا توجد سجلات لعرضها حاليًا.'
        )}
            </td>
          </tr>
        `;

      const start = filtered.length
        ? (page - 1) * perPage + 1
        : 0;

      $('#rowCount').textContent =
        `عرض ${start}–${Math.min(page * perPage, filtered.length)} من ${filtered.length.toLocaleString('ar')} سجل`;

      $('#pageButtons').innerHTML = filtered.length > perPage
        ? Array.from({ length: pages }, (_, index) => `
            <button class="ev-page-btn ${page === index + 1 ? 'active' : ''}"
                    data-page="${index + 1}">
              ${(index + 1).toLocaleString('ar')}
            </button>
          `).join('')
        : '';
    }

    function showRecord(row) {
      let html = `
        <div class="ev-detail-grid">
          ${config.columns.map(([key, label]) => `
            <div class="ev-detail-item">
              <small>${label}</small>
              <strong>${esc(row[key] ?? '—')}</strong>
            </div>
          `).join('')}
        </div>
      `;

      if (config.key === 'verification') {
        html += `
          <hr>
          <h6 class="fw-bold mb-3">المستندات المرفقة</h6>

          <div class="d-flex gap-2 flex-wrap">
            ${(row.documents || []).map(document => `
              <span class="badge text-bg-light border p-2">
                <i class="bi bi-file-earmark-pdf text-danger ms-1"></i>
                ${esc(document)}
              </span>
            `).join('') || `
              <span class="text-secondary">
                لا توجد مستندات مرفقة
              </span>
            `}
          </div>

          ${row.note
            ? `<p class="text-secondary small mt-3">${esc(row.note)}</p>`
            : ''}
        `;
      }

      openModal('تفاصيل السجل', html);
    }

    function formFor(row = {}) {
      const fields = config.fields.map(
        ([key, label, type, required, options]) => {
          const value = row[key] ?? '';

          if (type === 'select') {
            return `
              <div class="col-md-6">
                <label class="form-label">${label}</label>

                <select class="form-select"
                        name="${key}"
                        ${required ? 'required' : ''}>

                  <option value="">اختاري</option>

                  ${options.map(option => `
                    <option value="${esc(option)}"
                            ${value === option ? 'selected' : ''}>
                      ${option}
                    </option>
                  `).join('')}

                </select>
              </div>
            `;
          }

          if (type === 'textarea') {
            return `
              <div class="col-12">
                <label class="form-label">${label}</label>

                <textarea class="form-control"
                          rows="3"
                          name="${key}"
                          ${required ? 'required' : ''}>${esc(value)}</textarea>
              </div>
            `;
          }

          return `
            <div class="col-md-6">
              <label class="form-label">${label}</label>

              <input class="form-control"
                     type="${type}"
                     name="${key}"
                     value="${esc(value)}"
                     ${required ? 'required' : ''}>
            </div>
          `;
        }
      ).join('');

      openModal(
        row.id
          ? 'تعديل البيانات'
          : config.key === 'notifications'
            ? 'إنشاء إشعار'
            : 'إضافة مستخدم',

        `
          <form id="recordForm">
            <div class="row g-3">
              ${fields}
            </div>
          </form>
        `,

        `<button class="btn btn-ev" id="saveRecord">حفظ</button>`
      );

      $('#saveRecord').onclick = () => {
        const form = $('#recordForm');

        if (!form.reportValidity()) return;

        const record = { ...row };

        new FormData(form).forEach((value, key) => {
          record[key] = value;
        });

        if (!record.id) {
          record.id = config.key === 'notifications'
            ? `NT-${Date.now().toString().slice(-6)}`
            : Date.now();
        }

        if (config.key === 'users') {
          record.verified = record.type === 'عميل'
            ? 'غير مطلوب'
            : 'قيد المراجعة';
        }

        const next = row.id
          ? rows.map(item =>
            String(item.id) === String(row.id)
              ? record
              : item
          )
          : [record, ...rows];

        rows.splice(0, rows.length, ...next);

        saveRows(config.key, rows);

        bootstrap.Modal
          .getInstance($('#mainModal'))
          .hide();

        draw();
        notify('تم الحفظ بنجاح');
      };
    }

    // البحث والتصفية
    $('#tableSearch').addEventListener('input', () => {
      page = 1;
      draw();
    });

    document.querySelectorAll('.ev-filter').forEach(filter => {
      filter.addEventListener('change', () => {
        page = 1;
        draw();
      });
    });

    $('#perPage').addEventListener('change', event => {
      perPage = Number(event.target.value);
      draw();
    });

    // التنقل بين الصفحات
    $('#pageButtons').addEventListener('click', event => {
      const button = event.target.closest('[data-page]');

      if (button) {
        page = Number(button.dataset.page);
        draw();
      }
    });

    // أزرار الإجراءات
    $('#tableBody').addEventListener('click', event => {
      const button = event.target.closest('[data-action]');

      if (!button) return;

      const row = rows.find(
        item => String(item.id) === button.dataset.id
      );

      if (!row) return;

      const action = button.dataset.action;

      if (action === 'view') {
        showRecord(row);
        return;
      }

      if (action === 'edit') {
        formFor(row);
        return;
      }

      if (action === 'approve' || action === 'reject') {
        const nextStatus = action === 'approve'
          ? 'مقبول'
          : 'مرفوض';

        if (!confirm(
          `هل تريدين ${action === 'approve' ? 'قبول' : 'رفض'} طلب التوثيق؟`
        )) {
          return;
        }

        row.request_status = nextStatus;

        saveRows(config.key, rows);
        draw();
        notify('تم تحديث حالة الطلب');

        return;
      }

      if (action === 'review') {
        openModal(
          'نتيجة مراجعة بيانات الخدمة',

          `
            <p>
              اختاري نتيجة المراجعة للسجل:
              <strong>
                ${esc(row.name || row.model || row.provider || '')}
              </strong>
            </p>

            <label class="form-label" for="reviewStatus">
              حالة المراجعة
            </label>

            <select class="form-select" id="reviewStatus">
              <option>معتمدة</option>
              <option>مرفوضة</option>
              <option>قيد المراجعة</option>
            </select>
          `,

          `<button class="btn btn-ev" id="saveReview">حفظ</button>`
        );

        $('#saveReview').onclick = () => {
          row.status = $('#reviewStatus').value;

          saveRows(config.key, rows);

          bootstrap.Modal
            .getInstance($('#mainModal'))
            .hide();

          draw();
          notify('تم تحديث بيانات المراجعة');
        };

        return;
      }

      if (action === 'remove-rating') {
        if (!confirm('هل تريدين حذف هذا التقييم؟')) return;

        const next = rows.filter(
          item => String(item.id) !== String(row.id)
        );

        rows.splice(0, rows.length, ...next);

        saveRows(config.key, rows);
        draw();
        notify('تم حذف التقييم');
      }
    });

    if (config.add) {
      $('#addBtn').addEventListener('click', () => formFor());
    }

    // تصدير CSV
    $('#exportBtn').addEventListener('click', () => {
      const csv = [
        config.columns.map(column => column[1]),
        ...current.map(row =>
          config.columns.map(column => row[column[0]] ?? '')
        )
      ]
        .map(record =>
          record.map(value =>
            `"${String(value).replace(/"/g, '""')}"`
          ).join(',')
        )
        .join('\r\n');

      const blob = new Blob(
        ['\ufeff' + csv],
        { type: 'text/csv;charset=utf-8' }
      );

      const url = URL.createObjectURL(blob);
      const anchor = document.createElement('a');

      anchor.href = url;
      anchor.download = `${config.key}-ev-yemen.csv`;
      anchor.click();

      URL.revokeObjectURL(url);
    });

    draw();
  }

  // صفحة تسجيل الدخول
  function loginPage() {
    const token = csrfToken();
    const errors = window.EV_LOGIN_ERRORS || [];

    document.body.innerHTML = `
      <div class="ev-login-page">

        <div class="ev-login-card">

          <div class="ev-login-brand">
            <span class="ev-brand-mark">
              <img src="/admin/images/ev-yemen-app-icon.png" alt="شعار EV Yemen">
            </span>
            <strong>EV Yemen</strong>
          </div>

          <h1>تسجيل الدخول إلى لوحة التحكم</h1>

          <p>إدارة خدمات السيارات الكهربائية في اليمن</p>

          <div id="loginErrors"
               class="alert alert-danger ${errors.length ? '' : 'd-none'}"
               role="alert"></div>

          <form id="loginForm"
                action="/admin/login"
                method="POST"
                autocomplete="on">

            <input type="hidden"
                   name="_token"
                   value="${esc(token)}">

            <div class="mb-3">

              <label class="form-label" for="loginEmail">
                البريد الإلكتروني
              </label>

              <input id="loginEmail"
                     class="form-control"
                     type="email"
                     name="email"
                     placeholder="البريد الإلكتروني"
                     autocomplete="username"
                     required>

            </div>

            <div class="mb-3">

              <label class="form-label" for="loginPassword">
                كلمة المرور
              </label>

              <div class="input-group">

                <input id="loginPassword"
                       class="form-control"
                       type="password"
                       name="password"
                       placeholder="كلمة المرور"
                       autocomplete="current-password"
                       required>

                <button class="btn btn-outline-secondary"
                        type="button"
                        id="togglePassword"
                        aria-label="إظهار كلمة المرور">
                  <i class="bi bi-eye"></i>
                </button>

              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">

              <div class="form-check">

                <input class="form-check-input"
                       type="checkbox"
                       id="rememberMe"
                       name="remember"
                       value="1">

                <label class="form-check-label small"
                       for="rememberMe">
                  تذكرني
                </label>

              </div>
            </div>

            <button class="btn btn-ev w-100 mt-2" type="submit">
              تسجيل الدخول
            </button>

          </form>

        </div>
      </div>
    `;

    if (errors.length) {
      const errorBox = $('#loginErrors');
      errorBox.textContent = errors.join(' ');
    }

    $('#togglePassword').addEventListener('click', () => {
      const input = $('#loginPassword');
      const visible = input.type === 'password';

      input.type = visible ? 'text' : 'password';

      $('#togglePassword').innerHTML = `
        <i class="bi ${visible ? 'bi-eye-slash' : 'bi-eye'}"></i>
      `;

      $('#togglePassword').setAttribute(
        'aria-label',
        visible ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'
      );
    });
  }

  // تشغيل الصفحة المطلوبة
  function start() {
    if (PAGE === 'login') {
      loginPage();
      return;
    }
    // صفحات الحجوزات والمدفوعات تُعرض مباشرة من Laravel Blade
    if (['bookings', 'booking-show', 'payments'].includes(PAGE)) {
      return;
    }
    const app = $('#evApp');

    if (!app) {
      console.error('لم يتم العثور على العنصر #evApp');
      return;
    }

    app.innerHTML = appShell(PAGE);

    const [title, subtitle] = titles[PAGE] || titles.index;

    document.title = `${title} | EV Yemen`;

    $('#pageTitle').textContent = title;
    $('#pageSubtitle').textContent = subtitle;
    $('#breadcrumbCurrent').textContent = title;

    if (PAGE === 'index') {
      dashboard();
    } else if (configs[PAGE]) {
      renderTablePage();
    } else {
      $('#pageContent').innerHTML = `
        <div class="ev-card">
          ${emptyState(
        'bi-cone-striped',
        'الصفحة غير متاحة',
        ''
      )}
        </div>
      `;
    }

    const wrapper = document.querySelector('.sidebar-wrapper');

    if (
      wrapper &&
      window.OverlayScrollbarsGlobal?.OverlayScrollbars
    ) {
      try {
        window.OverlayScrollbarsGlobal.OverlayScrollbars(
          wrapper,
          {
            scrollbars: {
              theme: 'os-theme-light',
              autoHide: 'leave',
              clickScroll: true
            }
          }
        );
      } catch { }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }

})();
