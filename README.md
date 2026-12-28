# Organizer

[English](#english) | [Български](#български)

## English

A small web app for finding things at home. You describe your drawer organizers and boxes once, with photos, and later search for what is inside and where it is kept.

![An organizer with its drawers](docs/screenshots/en-organizer.jpg)

![On the phone: search, a drawer, describing drawers one by one](docs/screenshots/en-phone.jpg)

| Everything by place | Editing a drawer, dark theme |
| --- | --- |
| ![Everything by place](docs/screenshots/en-home.jpg) | ![Editing a drawer, dark theme](docs/screenshots/en-edit.jpg) |

### What it does

- **Organizers and boxes.** An organizer is a grid of drawers with addresses such as `B3`. A drawer can take up several cells, and you can drag it to move or resize it. A box has contents but no drawers.
- **Places.** Rooms, cabinets and shelves, one inside another.
- **Search** in names, contents and places. It does not matter whether you type `M3` with Latin or Cyrillic letters.
- **Photos** from the phone camera. You can photograph all drawers in a row first and describe them later.
- **QR labels** for drawers and boxes, on an A4 sheet.
- **Backup** of the database and all photos in one zip file.
- Bulgarian and English interface, light and dark theme.

It is made for one household. Everyone who has an account can see and change everything.

### Requirements

- PHP 8.2 or newer with the extensions `pdo_mysql`, `gd`, `exif`, `intl`, `mbstring` and `zip`
- MySQL 8
- [Composer](https://getcomposer.org/)

### Installation

1. Get the code:

   ```
   git clone https://github.com/NTsvetkov/Organizer.git
   cd Organizer
   ```

2. Copy `.env.example` to `.env` and fill in `APP_SECRET` and `DATABASE_URL`.

3. Install the packages and create the database:

   ```
   composer install
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate
   php bin/console app:user:create
   ```

   The last command asks for the name, email and password of the first user. More users can be added on the site.

4. Point your web server to the `public` folder. For a quick try, PHP's own server is enough:

   ```
   php -S localhost:8000 -t public
   ```

5. Open the site and sign in.

Photos can be up to 10 MB, so set `upload_max_filesize` and `post_max_size` in `php.ini` to at least that. The web server needs write access to `var` and `uploads`. The photos are kept in `uploads`, outside `public`, and are shown only after signing in.

### Backup

"Settings" in the menu has a button that downloads a copy. The same from the command line:

```
php bin/console app:backup /path/to/folder
php bin/console app:backup /path/to/copy.zip
php bin/console app:backup:restore /path/to/copy.zip
```

A folder gets a new file with the date in its name, while an existing zip file is replaced. Without a path, the copy goes to the current folder. Run the command from cron or Task Scheduler for automatic copies.

Restoring replaces the database and all photos. A copy of the present ones is saved in `var` first, and if something fails, nothing is changed. The MySQL user must be allowed to create databases, because the copy is first loaded in a separate one. On Linux, run the command as the user of the web server. The backup holds the users with their hashed passwords, so keep it private.

### Other commands

```
php bin/console app:user:create               # add a user
php bin/console app:user:reset-password       # set a new password for a user
php bin/console app:generate-thumbnails       # create missing photo thumbnails
```

### Development

Set `APP_ENV=dev` in `.env`. Run the tests with `php bin/phpunit`. Built with Symfony 7.4, Doctrine and Bootstrap 5.3.

### Credits

Started by [Nikolai Tsvetkov](https://github.com/NTsvetkov) and completed by [Claude](https://claude.com/claude-code), with a little help from Codex.

### License

[MIT](LICENSE)

## Български

Малко уеб приложение за намиране на неща вкъщи. Описваш веднъж органайзърите с чекмеджета и кутиите си, със снимки, а после търсиш какво има вътре и къде се намира.

![Органайзър с чекмеджетата му](docs/screenshots/bg-organizer.jpg)

![На телефона: търсене, чекмедже, описване подред](docs/screenshots/bg-phone.jpg)

| Всичко по места | Редакция на чекмедже, тъмна тема |
| --- | --- |
| ![Всичко по места](docs/screenshots/bg-home.jpg) | ![Редакция на чекмедже, тъмна тема](docs/screenshots/bg-edit.jpg) |

### Какво прави

- **Органайзъри и кутии.** Органайзърът е мрежа от чекмеджета с адреси като `B3`. Едно чекмедже може да заема няколко клетки и се мести и разпъва с влачене. Кутията има съдържание, но няма чекмеджета.
- **Места.** Стаи, шкафове и рафтове, едно в друго.
- **Търсене** в имената, съдържанието и местата. Няма значение дали ще напишеш `M3` на латиница или на кирилица.
- **Снимки** направо от камерата на телефона. Може първо да снимаш всички чекмеджета подред, а после да ги опишеш.
- **QR етикети** за чекмеджета и кутии, на лист A4.
- **Резервно копие** на базата и всички снимки в един zip файл.
- Български и английски език, светла и тъмна тема.

Направено е за едно домакинство. Всеки, който има потребител, вижда и променя всичко.

### Изисквания

- PHP 8.2 или по-нова версия с разширенията `pdo_mysql`, `gd`, `exif`, `intl`, `mbstring` и `zip`
- MySQL 8
- [Composer](https://getcomposer.org/)

### Инсталиране

1. Свали кода:

   ```
   git clone https://github.com/NTsvetkov/Organizer.git
   cd Organizer
   ```

2. Копирай `.env.example` като `.env` и попълни `APP_SECRET` и `DATABASE_URL`.

3. Инсталирай пакетите и създай базата:

   ```
   composer install
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate
   php bin/console app:user:create
   ```

   Последната команда пита за име, имейл и парола на първия потребител. Други потребители се добавят от сайта.

4. Насочи уеб сървъра към папката `public`. За бърза проба стига и вграденият сървър на PHP:

   ```
   php -S localhost:8000 -t public
   ```

5. Отвори сайта и влез.

Снимките може да са до 10 MB, затова `upload_max_filesize` и `post_max_size` в `php.ini` трябва да са поне толкова. Уеб сървърът трябва да може да пише в `var` и `uploads`. Снимките са в `uploads`, извън `public`, и се показват само след вход.

### Резервно копие

В „Настройки“ от менюто има бутон, който сваля копие. Същото от командния ред:

```
php bin/console app:backup /път/до/папка
php bin/console app:backup /път/до/копие.zip
php bin/console app:backup:restore /път/до/копие.zip
```

В папка се създава нов файл с дата в името, а съществуващ zip файл се заменя. Без път копието отива в текущата папка. За автоматични копия пусни командата от cron или Task Scheduler.

Възстановяването заменя базата и всички снимки. Преди това копие на сегашните се записва в `var`, а ако нещо се провали, нищо не се променя. Потребителят на MySQL трябва да може да създава бази, защото копието се зарежда първо в отделна. На Linux пускай командата като потребителя на уеб сървъра. В копието са и потребителите с хешираните им пароли, затова не го споделяй.

### Други команди

```
php bin/console app:user:create               # добавя потребител
php bin/console app:user:reset-password       # нова парола за потребител
php bin/console app:generate-thumbnails       # създава липсващите миниатюри
```

### Разработка

Сложи `APP_ENV=dev` в `.env`. Тестовете се пускат с `php bin/phpunit`. Използва Symfony 7.4, Doctrine и Bootstrap 5.3.

### Автори

Проектът е започнат от [Николай Цветков](https://github.com/NTsvetkov) и е дописан от [Claude](https://claude.com/claude-code), с малка помощ от Codex.

### Лиценз

[MIT](LICENSE)
