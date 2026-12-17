USE `monolit_kitchen`;

-- Local demo account
INSERT INTO `users` (`login`, `password_hash`, `role`) VALUES
('admin', '$2y$10$KIDUEjtwwjOqsCpRvo4gpe1XP8V99tDP28P3yffcHHZv5O725qpOK', 'admin')
ON DUPLICATE KEY UPDATE `role` = VALUES(`role`);

INSERT INTO `site_settings` (`setting_group`, `setting_key`, `label`, `value`, `field_type`) VALUES
('general',  'brand_name',     'Название бренда',                    'Монолит Кухни', 'text'),
('general',  'meta_title',     'Заголовок вкладки',          'Кухни на заказ в Ижевске | Монолит Кухни', 'text'),
('general',  'footer_note',    'Описание в футере',                  'Проектирование и изготовление кухонь по индивидуальным размерам. Собственное производство.', 'textarea'),
('general',  'copyright_text', 'Копирайт в футере',                  '© 2026 Монолит Кухни', 'text'),
('hero',     'hero_title',     'Главный заголовок',      'Кухни на заказ в Ижевске', 'text'),
('hero',     'hero_lead',      'Подзаголовок первого экрана',        'Укажите длину стен и выберите материалы. Сразу увидите план кухни и примерную стоимость. Телефон для расчёта не нужен.', 'textarea'),
('hero',     'hero_btn_text',  'Текст кнопки',                   'Рассчитать кухню', 'text'),
('hero',     'hero_image',     'Путь к фото первого экрана',         'assets/img/hero-kitchen.jpg', 'text'),
('contacts', 'phone_display',  'Телефон для отображения',            '+7 (3412) 00-00-00', 'text'),
('contacts', 'email',          'Email для заявок',                   'order@monolit-kitchen.ru', 'text'),
('contacts', 'address',        'Адрес шоурума и производства',       'Ижевск, ул. Складочная, 1', 'text'),
('contacts', 'work_hours',     'График работы',                      'Ежедневно с 9:00 до 21:00', 'text'),
('legal',    'privacy_policy', 'Текст политики конфиденциальности',  'Настоящая Политика конфиденциальности определяет порядок обработки и защиты персональных данных пользователей сайта. Отправляя заявку, вы соглашаетесь на обработку контактных данных исключительно для расчета стоимости и обратной связи по проекту.', 'textarea'),
('telegram', 'tg_enabled',     'Включить отправку заявок в Telegram', '0', 'checkbox'),
('telegram', 'tg_bot_token',   'Токен Telegram-бота',                '', 'text'),
('telegram', 'tg_chat_id',     'Chat ID получателя',                 '', 'text')
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`);

INSERT INTO `facts` (`id`, `value_text`, `description`, `sort_order`, `is_active`) VALUES
(1, '21 рабочий день', 'Точный срок изготовления с неустойкой в договоре', 1, 1),
(2, 'Гарантия 5 лет',  'На корпуса, фасады и фурнитуру Blum / Hettich',    2, 1),
(3, 'Замер 0 ₽',       'Инженер привезет образцы фасадов и столешниц',     3, 1),
(4, 'Рассрочка 0%',    'Оплата частями без переплаты банку на 6 месяцев',  4, 1)
ON DUPLICATE KEY UPDATE `value_text` = VALUES(`value_text`), `description` = VALUES(`description`), `sort_order` = VALUES(`sort_order`);

INSERT INTO `pricing_base` (`param_key`, `label`, `value`, `unit`) VALUES
('basePerMeter',      'Цена за метр кухни',           44000.0000, '₽/м'),
('islandPerMeter',    'Погонный метр кухонного острова',       54000.0000, '₽/м'),
('cornerModuleFee',   'Доплата за сложный угловой узел',       12000.0000, '₽'),
('spread',            'Допустимое отклонение цены',                   0.0750, 'доля'),
('installmentMonths', 'Срок беспроцентной рассрочки',              6.0000, 'мес.')
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`);

INSERT INTO `quiz_options` (`category`, `option_key`, `title`, `note`, `badge`, `image_path`, `price_type`, `price_value`, `sort_order`, `is_active`) VALUES
('layout',     'straight',   'Прямая',                             'Вдоль одной стены, оптимально для студий и компактных помещений', '1 стена',         'assets/img/layout-straight.jpg', 'none',  0.0000, 1, 1),
('layout',     'corner',     'Угловая',                            'Задействует смежный угол и формирует эргономичный рабочий треугольник', '2 стены',   'assets/img/layout-corner.jpg',   'none',  0.0000, 2, 1),
('layout',     'u',          'П-образная',                         'Максимум систем хранения и рабочей поверхности для готовки',      '3 стены',         'assets/img/layout-u.jpg',        'none',  0.0000, 3, 1),
('layout',     'island',     'С островом',                         'Для просторных кухонь-гостиных от 18 м² с отдельной зоной сервировки', 'Линия + остров', 'assets/img/layout-island.jpg', 'none', 0.0000, 4, 1),

('height',     'standard',   'Стандарт 720 мм',                    'Общая высота гарнитура 2150 мм, легкий силуэт',                   'База',            '', 'coeff', 1.0000, 1, 1),
('height',     'ceiling',    'В потолок с антресолями',            'Высота до 2700 мм, +30% полезного объема хранения',               '+18%',            '', 'coeff', 1.1800, 2, 1),

('facade',     'mdf',        'МДФ эмаль',                          '6 слоев итальянского лака, без кромок, более 2000 оттенков RAL',  'База',            '', 'coeff', 1.0000, 1, 1),
('facade',     'fenix',      'Пластик Fenix / HPL',                'Суперматовый нано-пластик, не оставляет отпечатков',              '+14%',            '', 'coeff', 1.1400, 2, 1),
('facade',     'veneer',     'Шпон / массив дуба',                 'Натуральный срез дерева с выраженной текстурой под матовым маслом', '+28%',          '', 'coeff', 1.2800, 3, 1),
('facade',     'consult',    'Помогите выбрать',                   'Подготовим расчет сразу в двух вариантах под ваш бюджет',         '2 сметы',         '', 'coeff', 1.0700, 4, 1),

('countertop', 'hpl',        'Влагостойкий HPL 38 мм',             'Еврозапил без алюминиевых планок, стойкость к влаге',             'База',            '', 'coeff', 1.0000, 1, 1),
('countertop', 'compact',    'Компакт-плита 12 мм',                'Тонкий монолитный профиль, абсолютная водостойкость',             '+16%',            '', 'coeff', 1.1600, 2, 1),
('countertop', 'acrylic',    'Акриловый камень',                   'Бесшовная склейка любой геометрии, легко реставрируется',         '+26%',            '', 'coeff', 1.2600, 3, 1),
('countertop', 'quartz',     'Кварцевый агломерат',                '93% натурального кварца: не боится ножей и горячей посуды',       '+42%',            '', 'coeff', 1.4200, 4, 1),

('hardware',   'standard',   'Базовая с доводчиками (GTV / Boyard)', 'Плавное закрывание всех петель и ящиков скрытого монтажа',      'База',            '', 'coeff', 1.0000, 1, 1),
('hardware',   'blum',       'Blum / Hettich (Австрия / Германия)',  'Тандембоксы полного выдвижения, подъемники Aventos',            '+15%',            '', 'coeff', 1.1500, 2, 1),
('hardware',   'gola',       'Интегрированный профиль Gola + Blum',  'Чистая геометрия фасадов без накладных ручек',                  '+22%',            '', 'coeff', 1.2200, 3, 1),

('extras',     'led',        'Врезная LED-подсветка',              'Профиль в дне верхних шкафов с сенсорным диммером',               '+14 000 ₽',       '', 'fixed', 14000.0000, 1, 1),
('extras',     'tall',       'Колонна под духовой шкаф и СВЧ',     'Встройка техники на уровне груди + два глубоких ящика снизу',     '+28 000 ₽',       '', 'fixed', 28000.0000, 2, 1),
('extras',     'cornerMech', 'Выдвижной «волшебный уголок»',       'Полный доступ в труднодоступную угловую тумбу без наклонов',      '+24 000 ₽',       '', 'fixed', 24000.0000, 3, 1),
('extras',     'appliances', 'Установка и подключение техники',    'Врезка мойки, варочной панели, монтаж вытяжки и посудомойки',     '+12 000 ₽',       '', 'fixed', 12000.0000, 4, 1),

('timeline',   'soon',       'В ближайший месяц',                  '', '', '', 'none', 0.0000, 1, 1),
('timeline',   'rough',      'Через 1-3 месяца, сейчас идёт ремонт',     '', '', '', 'none', 0.0000, 2, 1),
('timeline',   'estimate',   'Пока прицениваюсь',                  '', '', '', 'none', 0.0000, 3, 1)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `projects` (`id`, `title`, `subtitle`, `image_path`, `price_display`, `days_count`, `preset_json`, `sort_order`, `is_active`) VALUES
(
  1,
  'Графитовая прямая кухня 3.4 м',
  'МДФ эмаль · HPL 38 мм · Blum / Hettich · LED-подсветка',
  'assets/img/layout-straight.jpg',
  '185 000 ₽',
  19,
  '{"layout":"straight","wallA":3.4,"height":"standard","facade":"mdf","countertop":"hpl","hardware":"blum","extras":["led"]}',
  1, 1
),
(
  2,
  'Угловая кухня до потолка 3.2 × 2.0 м',
  'Fenix NTM · Компакт-плита 12 мм · Gola + Blum · Пенал под технику',
  'assets/img/layout-corner.jpg',
  '345 000 ₽',
  21,
  '{"layout":"corner","wallA":3.2,"wallB":2.0,"height":"ceiling","facade":"fenix","countertop":"compact","hardware":"gola","extras":["led","tall"]}',
  2, 1
),
(
  3,
  'Кухня-гостиная с островом 3.8 + 1.8 м',
  'Шпон дуба · Кварцевый агломерат · Gola + Blum · Монтаж техники',
  'assets/img/layout-island.jpg',
  '590 000 ₽',
  24,
  '{"layout":"island","wallA":3.8,"islandLen":1.8,"height":"ceiling","facade":"veneer","countertop":"quartz","hardware":"gola","extras":["led","tall","appliances"]}',
  3, 1
)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `subtitle` = VALUES(`subtitle`), `price_display` = VALUES(`price_display`), `preset_json` = VALUES(`preset_json`);

INSERT IGNORE INTO `leads` (`order_code`, `name`, `phone`, `channel`, `layout`, `size_summary`, `specs_json`, `price_min`, `price_max`, `timeline`, `utm_json`, `status`, `manager_note`) VALUES
(
  'МК-4821',
  'Алексей',
  '+7 (912) 000-11-22',
  'Telegram',
  'corner',
  '3.2 × 2.0 м',
  '{"wallA":3.2,"wallB":2.0,"wallC":2.0,"islandLen":1.8,"height":"ceiling","facade":"fenix","countertop":"compact","hardware":"gola","extras":["led","tall"]}',
  415000,
  485000,
  'rough',
  '{"utm_source":"yandex","utm_medium":"cpc","utm_campaign":"kitchen_quiz"}',
  'new',
  'Отправить схему розеток до черновой электрики'
),
(
  'МК-4819',
  'Елена',
  '+7 (912) 000-33-44',
  'MAX',
  'straight',
  '3.4 м',
  '{"wallA":3.4,"wallB":2.2,"wallC":2.0,"islandLen":1.8,"height":"standard","facade":"mdf","countertop":"hpl","hardware":"blum","extras":["led"]}',
  170000,
  200000,
  'soon',
  '{}',
  'measured',
  'Замер назначен на субботу 11:00'
);
