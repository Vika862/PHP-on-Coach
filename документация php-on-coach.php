<?php 
// Полная документация PHP-on-Couch 4.x
// документация может содержать ошибки, проошу прощения 
// Оглавление
// Введение и установка

// Класс Couch (Низкоуровневый)

// Класс CouchClient (Основной API)

// Класс CouchDocument (Data Mapper)

// Класс CouchAdmin (Управление пользователями)

// Класс CouchReplicator (Репликация)

// Классы адаптеров HTTP

// Исключения

// Полные примеры кода

1. Введение и установка
PHP-on-Couch — библиотека для взаимодействия с CouchDB из PHP. Поддерживает CouchDB 3.x и 2.x .

// Установка через Composer

composer require php-on-couch/php-on-couch

- Подключение
$autoloader = join(DIRECTORY_SEPARATOR,[__DIR__,'vendor','Autoload.php']);
require $autoloader;

use PHPOnCouch\CouchClient;
use PHPOnCouch\CouchDocument;
use PHPOnCouch\CouchAdmin;
use PHPOnCouch\CouchReplicator;
use PHPOnCouch\Couch;


- Создание клиента

// Анонимный доступ
$client = new CouchClient('http://localhost:5984', 'my_database');

// С авторизацией в DSN
$client = new CouchClient('http://user:pass@localhost:5984', 'my_database');

// Cookie-аутентификация
$client = new CouchClient('http://localhost:5984', 'my_database', ['cookie_auth' => true]);

// Раздельная передача credentials
$client = new CouchClient('http://localhost:5984', 'my_database');
$client->setCredentials('username', 'password');


2. Класс Couch (Низкоуровневый)
Базовый класс для HTTP-коммуникации с CouchDB. Обычно не используется напрямую — все методы доступны через CouchClient .

Методы
Метод	                                                              Описание
dsn()	                                                             Возвращает DSN текущего подключения
options()	                                                         Возвращает массив опций подключения
query($method, $url, $parameters, $data, $contentType)	             Отправка произвольного запроса
continuousQuery($callable, $method, $url, $parameters, $data)	     Постоянный запрос к _changes с колбэком на каждую строку 
storeFile($url, $file, $contentType)	                                 Отправка файла с диска в теле запроса
storeAsFile($url, $data, $contentType)	                             Отправка строковых данных в теле запроса
getAdapter()                                                     	 Возвращает текущий HTTP-адаптер
setAdapter(CouchHttpAdapterInterface $adapter)	                     Устанавливает HTTP-адаптер 


// Пример использования continuousQuery

$couch = new Couch('http://localhost:5984');
$couch->continuousQuery(function($line, $client) {
    echo "Изменение: " . $line . "\n";
    return true; // true — продолжить, false — остановить
}, 'GET', '/mydb/_changes?feed=continuous&since=now');




3. Класс CouchClient (Основной API)
Главный класс для всех операций с CouchDB. Наследует методы класса Couch .

3.1. Работа с базами данных

// Список всех БД
$databases = $client->listDatabases();

// Создание БД
if (!$client->databaseExists()) {
    $client->createDatabase();
}

// Получение информации о БД
$info = $client->getDatabaseInfos();

// Удаление БД
$client->deleteDatabase();

// Генерация UUID
$uuids = $client->getUuids(5); // 5 UUID

// Получение изменений БД
$changes = $client->getChanges();


3.2. Работа с документами (CRUD)

// === CREATE ===
$doc = new stdClass();
$doc->title = "Hello World";
$doc->type = "article";
$doc->created = date('c');
$response = $client->storeDoc($doc);
// $response->id — ID документа
// $response->rev — ревизия

// С указанием ID
$doc->_id = "my_custom_id";
$response = $client->storeDoc($doc);

// === READ ===
$doc = $client->getDoc('some_doc_id');

// Проверка существования документа
if ($client->docExists('some_doc_id')) {
    // ...
}

// Получение нескольких документов по ID
$docs = $client->keys(['id1', 'id2', 'id3'])->getAllDocs();

// Получение всех документов (с опциями)
$allDocs = $client->include_docs(true)->limit(50)->getAllDocs();

// === UPDATE ===
$doc->title = "Updated Title";
$doc->modified = date('c');
$client->storeDoc($doc); // Требуется актуальный _rev

// === DELETE ===
$client->deleteDoc($doc);
// или по ID
$client->deleteDoc('some_doc_id');

// === COPY ===
$client->copyDoc('source_id', 'target_id');

// === BULK OPERATIONS ===
$docs = [$doc1, $doc2, $doc3];
$client->storeDocs($docs);
$client->deleteDocs($docs);

// === МАССОВОЕ ОБНОВЛЕНИЕ С РАЗНЫМИ РЕВИЗИЯМИ ===
$docs = [
    ['_id' => 'doc1', '_rev' => '1-xxx', 'field' => 'value1'],
    ['_id' => 'doc2', '_rev' => '2-yyy', 'field' => 'value2']
];
$response = $client->storeDocs($docs);
// В ответе — массив с результатами (ok, id, rev, error)

// === МАССОВОЕ УДАЛЕНИЕ ===
$docs = [
    ['_id' => 'doc1', '_rev' => '1-xxx'],
    ['_id' => 'doc2', '_rev' => '2-yyy']
];
$client->deleteDocs($docs);


3.2.1 Дополнительные типы документов
// === РАБОТА С ДИЗАЙН-ДОКУМЕНТАМИ ===
$client->getDesignDoc('design_doc_name');
$client->storeDesignDoc($designDoc);
$client->deleteDesignDoc('design_doc_name');

// === РАБОТА С ЛОКАЛЬНЫМИ ДОКУМЕНТАМИ (не реплицируются) ===
$client->getLocalDoc('_local/some_id');
$client->storeLocalDoc($doc);
$client->deleteLocalDoc('_local/some_id');

// === ОЧИСТКА ИНДЕКСОВ ===
$client->cleanupIndexes();

// === ПОЛУЧЕНИЕ ПОЛНОГО СПИСКА ДОКУМЕНТОВ С КЛЮЧАМИ ===
$client->startkey('key1')->endkey('key2')->getAllDocs();

// === ПАРТИЦИОНИРОВАННЫЕ БД (CouchDB 3.x) ===
$client->getPartitionInfo('partition_name');
$client->getPartitionDocs('partition_name');
$client->getPartitionView('design_doc', 'view_name', 'partition_name');


3.3. Mango-запросы (CouchDB 2.x/3.x)


// === СОЗДАНИЕ ИНДЕКСА ===
$index = $client->createIndex(
    ['firstName', 'lastName', 'birthDate'], // поля
    'personIdx',    // имя индекса
    'person',       // design document
    'json'          // тип (только 'json')
);
// Результат: { "result":"created", "id":"_design/person", "name":"personIdx" } [citation:10]

// === ПОЛУЧЕНИЕ СПИСКА ИНДЕКСОВ ===
$indexes = $client->getIndexes();

// === ПРОСТОЙ FIND ===
$selector = ['age' => ['$gt' => 18]];
$result = $client->find($selector);
// Возвращает полный ответ CouchDB: { "docs": [...], "bookmark": "...", "warning": ... } [citation:1]

// === FIND С ОПЦИЯМИ ===
$docs = $client->find(
    $selector,                    // селектор
    ['name', 'age', 'email'],    // только эти поля
    ['name' => 'asc'],           // сортировка
    'personIdx'                  // использовать конкретный индекс
);

// === EXPLAIN (план выполнения) ===
$explanation = $client->explain($selector);

// === ЦЕПОЧКИ ДЛЯ FIND ===
$docs = $client->limit(10)
               ->skip(20)
               ->sort(['age' => 'desc'])
               ->fields(['name', 'age'])
               ->find(['active' => true]);

// Полный список операторов Mango-селекторов

|  Оператор |      Описание        |                     Пример                       |
|-----------|----------------------|--------------------------------------------------|
|   `$eq`   |         Равно        |             `['age' => ['$eq' => 25]]`           |
|   `$neq`  |       Не равно       |         `['status' => ['$neq' => 'deleted']]`    |
|   `$gt`   |        Больше        |             `['price' => ['$gt' => 100]]`        |
|   `$gte`  |   Больше или равно   |            `['price' => ['$gte' => 100]]`        |
|   `$lt`   |        Меньше        |              `['age' => ['$lt' => 18]]`          |
|   `$lte`  |   Меньше или равно   |             `['age' => ['$lte' => 18]]`          |
|   `$in`   |      В массиве       | `['status' => ['$in' => ['active', 'pending']]]` |
|   `$nin`  |     Не в массиве     |     `['status' => ['$nin' => ['deleted']]]`      |
|   `$and`  |          И           |       `['$and' => [условие1, условие2]]`         |
|   `$or`   |         Или          |          `['$or' => [условие1, условие2]]`       |
|   `$not`  |          Не          |         `['$not' => ['age' => ['$eq' => 25]]]`   |
|   `$nor`  |       Ни одно        |         `['$nor' => [условие1, условие2]]`       |
| `$exists` |    Существует поле   |         `['email' => ['$exists' => true]]`       |
|  `$type`  |      Тип данных      |          `['age' => ['$type' => 'number']]`      |
| `$regex`  | Регулярное выражение |         `['name' => ['$regex' => '^J']]`         |

3.4. Представления (Views)

// Базовый вызов
$result = $client->getView('design_doc_name', 'view_name');

// С параметрами (цепочка методов)
$result = $client->limit(10)
                 ->descending(true)
                 ->startkey([2019, 1, 1])
                 ->endkey([2019, 12, 31])
                 ->include_docs(true)
                 ->group(true)
                 ->group_level(2)
                 ->stale('update_after') // для старых данных
                 ->getView('orders', 'by-date');

// Параметры в массиве
$result = $client->getView('design', 'view', [
    'limit' => 10,
    'descending' => true,
    'include_docs' => true
]);

// Получение информации о представлении
$info = $client->getViewInfo('design_doc', 'view_name');


// Параметры представлений (Views)

   |    Параметр    |   Тип   |                            Описание                           |
// |----------------|---------|---------------------------------------------------------------|
// |       `key`    |  mixed  |                Получить документ с конкретным ключом          |
// |    `startkey`  |  mixed  |                Начальный ключ диапазона                       |
// |    `endkey`    |  mixed  |                Конечный ключ диапазона                        |
// |     `keys`     |  array  |                Массив ключей для получения                    |
// |     `limit`    |   int   |                Максимальное количество строк                  |
// |     `skip`     |   int   |                Пропустить N строк                             |
// |  `descending`  |   bool  |                Обратный порядок (false/true)                  |
// | `include_docs` |   bool  |                Включить полные документы                      |
// |     `reduce`   |   bool  |                Включить reduce-функцию                        |
// |     `group `   |   bool  |                Группировать по ключу                          |
// |  `group_level` |   int   |                Уровень группировки                            |
// |     `stale`    |  string | "ok" (старые данные), "update_after" (обновить после запроса) |

3.5. Вложения (Attachments)

// === ИЗ ФАЙЛА ===
$response = $client->storeAttachment($doc, '/path/to/file.pdf', 'application/pdf');
// С указанием имени файла
$response = $client->storeAttachment($doc, '/path/to/file.pdf', 'application/pdf', 'custom_name.pdf');

// === ИЗ СТРОКИ ===
$data = "Hello world!\nAnother Line";
$response = $client->storeAsAttachment($doc, $data, 'file.txt', 'text/plain');

// === ПОЛУЧЕНИЕ URL ВЛОЖЕНИЯ ===
$url = $client->getAttachmentUri($doc, 'file.txt');

// === УДАЛЕНИЕ ===
$client->deleteAttachment($doc, 'file.txt');

// === РАБОТА С ВЛОЖЕНИЯМИ ЧЕРЕЗ CouchDocument ===
$doc = new CouchDocument($client);
$doc->storeAttachment('/path/to/file.pdf', 'application/pdf');
$doc->deleteAttachment('file.txt');
// === ПОЛУЧЕНИЕ СПИСКА ВСЕХ ВЛОЖЕНИЙ ===
$doc = $client->getDoc('doc_id');
$attachments = $doc->_attachments ?? [];

foreach ($attachments as $name => $info) {
    echo "Attachment: $name, Size: {$info->length}, Type: {$info->content_type}\n";
}

// === ПОЛУЧЕНИЕ СОДЕРЖИМОГО ВЛОЖЕНИЯ ===
$content = $client->getFile($doc->getAttachmentUri('file.txt'));

// === СОХРАНЕНИЕ ВЛОЖЕНИЯ НА ДИСК ===
file_put_contents('/local/path/file.pdf', $client->getFile($attachmentUrl));


3.6. Копирование документов с обновлением полей

// Копирование с модификацией
$client->copyDoc('source_id', 'target_id', [
    'title' => 'New Title',
    'copied_from' => 'source_id'
]);

3.7. Отладочная информация

// === ПОЛУЧЕНИЕ ПОСЛЕДНЕГО ОТВЕТА ===
$lastResponse = $client->getRawResponse();

// === ПОСЛЕДНИЙ HTTP-СТАТУС ===
$status = $client->getHttpStatusCode();

// === ВКЛЮЧЕНИЕ РЕЖИМА ОТЛАДКИ ===
$client->setDebug(true); // Будет выводить все запросы и ответы

4. Класс CouchDocument (Data Mapper)
Объектно-ориентированная обёртка над документами с автоматическим сохранением изменений (Active Record) .

4.1. Базовое использование

// === СОЗДАНИЕ НОВОГО ДОКУМЕНТА ===
$doc = new CouchDocument($client);
$doc->type = "article";
$doc->title = "My First Article";
$doc->content = "Lorem ipsum...";
// Документ автоматически сохранён в БД!
echo "Document ID: " . $doc->id(); // выводит сгенерированный ID

// === С УКАЗАНИЕМ ID ===
$doc = new CouchDocument($client);
$doc->_id = "article_123";
$doc->title = "Specific ID Article";
// Сохраняется с ID "article_123"

// === МАССОВАЯ УСТАНОВКА СВОЙСТВ ===
$doc = new CouchDocument($client);
$doc->set([
    '_id' => 'john_smith',
    'name' => 'Smith',
    'firstname' => 'John',
    'email' => 'john@example.com'
]); // Сохраняется один раз [citation:7]

// === ЗАГРУЗКА СУЩЕСТВУЮЩЕГО ДОКУМЕНТА ===
$doc = CouchDocument::getInstance($client, 'john_smith');
echo $doc->name;      // "Smith"
echo $doc->_rev;      // ревизия документа

// === ОБНОВЛЕНИЕ ===
$doc->name = "Brown";   // Автоматически сохраняется в БД
$doc->email = "brown@example.com";
// Документ обновляется при каждом изменении свойства

// === УДАЛЕНИЕ СВОЙСТВА ===
unset($doc->email);     // Удаляет поле и сохраняет документ



4.2. API Reference CouchDocument


           Метод	                                                        Описание
// set($key, $value)                           	         Установка одного свойства с автосохранением
// set(array $params)                                    Массовая установка свойств, одно сохранение
// setAutocommit(bool $autoCommit)	                     Включение/отключение автосохранения
// getAutocommit()	                                     Возвращает статус автосохранения
// record()	                                             Принудительное сохранение (при выключенном autocommit)
// remove($key)	                                         Удаление свойства
// id()	                                                 Возвращает ID документа
// getUri()	                                             Возвращает URI документа
// getFields()	                                         Возвращает все поля документа как объект stdClass
// storeAttachment($file, $contentType, $filename) 	     Добавляет вложение из файла на диске
// storeAsAttachment($data, $filename, $contentType)	 Добавляет вложение из строки (текст/бинарные данные)
// deleteAttachment($name)	                             Удаляет вложение по имени
// getAttachmentUri($name)	                             Возвращает URL для доступа к вложению





4.3. Управление автосохранением

$doc = new CouchDocument($client);
$doc->setAutocommit(false);
$doc->_id = "manual_doc";
$doc->type = "manual";
$doc->title = "Manual save example";
// Документ ещё не сохранён!

$doc->record(); // Теперь сохранён

$doc->title = "Changed title";
// Изменения не сохранены — autocommit выключен
$doc->record(); // Сохраняем изменения



5. Класс CouchAdmin (Управление пользователями)
Класс для управления пользователями и правами доступа .

Методы

$admin = new CouchAdmin($client);

// === АДМИНИСТРАТОРЫ СЕРВЕРА ===
$admin->createAdmin("adminUser", "secret_password");
$admin->getAllAdmins();

// === ОБЫЧНЫЕ ПОЛЬЗОВАТЕЛИ ===
$admin->createUser("john_doe", "pass123");
$admin->deleteUser("john_doe");
$admin->getAllUsers();

// === НАЗНАЧЕНИЕ РОЛЕЙ ===
$admin->setRolesToUser("john_doe", ['writer', 'editor', 'viewer']);

// === СОЗДАНИЕ ПОЛЬЗОВАТЕЛЯ С РОЛЯМИ ===
$admin->createUser("john_doe", "pass123", ['editor', 'viewer']);

// === ПОЛУЧЕНИЕ ИНФОРМАЦИИ О ПОЛЬЗОВАТЕЛЕ ===
$user = $admin->getUser("john_doe");

// === СМЕНА ПАРОЛЯ ===
$admin->changeUserPassword("john_doe", "new_password");

// === ПРАВА НА ТЕКУЩУЮ БАЗУ ДАННЫХ ===
$admin->addDatabaseAdminUser("john_doe");    // Сделать админом БД
$admin->removeDatabaseAdminUser("john_doe");
$admin->addDatabaseUser("john_doe");         // Обычный пользователь БД
$admin->removeDatabaseUser("john_doe");




6. Класс CouchReplicator (Репликация)
Управление репликацией между базами данных CouchDB .

use PHPOnCouch\CouchReplicator;

// === СОЗДАНИЕ РЕПЛИКАЦИИ ===
$source = new CouchClient('http://localhost:5984', 'source_db');
$target = new CouchClient('http://localhost:5984', 'target_db');

$replicator = new CouchReplicator($target);

// Простая репликация
$replicator->from($source->getDatabaseUrl())
           ->to($target->getDatabaseUrl())
           ->continuous(true)  // постоянная репликация
           ->createTarget(true) // создать целевую БД если не существует
           ->start();

// === РЕПЛИКАЦИЯ С ФИЛЬТРОМ ===
$replicator->from($source->getDatabaseUrl())
           ->to($target->getDatabaseUrl())
           ->filter('replication_rules/no_str_in_doc')
           ->queryParams(['needle' => '_design']) // параметры для фильтра
           ->start();

// === ОСТАНОВКА РЕПЛИКАЦИИ ===
$replicator->stop('replication_id');

// === ПОЛУЧЕНИЕ ДОКУМЕНТА РЕПЛИКАЦИИ ===
$repDoc = $replicator->getReplicationDocument('replication_id');


7. Классы адаптеров HTTP
Библиотека поддерживает два HTTP-адаптера .

7.1. Доступные адаптеры

     Адаптер	                                       Описание
CouchHttpAdapterCurl	                Использует cURL (по умолчанию)
CouchHttpAdapterSocket         	        Использует сокеты (требуется для continuousQuery)


7.2. Смена адаптера

use PHPOnCouch\Couch;
use PHPOnCouch\Adapter\CouchHttpAdapterSocket;
use PHPOnCouch\Adapter\CouchHttpAdapterCurl;

$couch = new Couch('http://localhost:5984');

// Установка сокет-адаптера
$socketAdapter = new CouchHttpAdapterSocket([]);
$couch->setAdapter($socketAdapter);

// Установка cURL-адаптера
$curlAdapter = new CouchHttpAdapterCurl([]);
$couch->setAdapter($curlAdapter);

// Получение текущего адаптера
$adapter = $couch->getAdapter();



8. Исключения
Все исключения наследуются от базового класса Exception .

                    Таблица соответствия HTTP-кодов и исключений

   | HTTP код |             Исключение              |           Описание         |
// |----------|-------------------------------------|----------------------------|
// | 200-299  |              -                      |             Успех          |
// |   400    |      `CouchBadRequestException`     | Неверный синтаксис запроса |
// |   401    |      `CouchUnauthorizedException`   |  Требуется аутентификация  |
// |   403    |      `CouchForbiddenException`      | Доступ запрещён (нет прав) |
// |   404    |       `CouchNotFoundException`      |      Ресурс не найден      |
// |   409    |       `CouchConflictException`      |      Конфликт ревизий      |
// |   412    |  `CouchPreconditionFailedException` |     Не выполнен if-match   |
// |   500    | `CouchInternalServerErrorException` |     Ошибка на сервере      |


Обработка исключений

use PHPOnCouch\Exceptions\CouchNotFoundException;
use PHPOnCouch\Exceptions\CouchConflictException;

try {
    $doc = $client->getDoc('non_existent_id');
} catch (CouchNotFoundException $e) {
    echo "Документ не найден: " . $e->getMessage();
} catch (CouchConflictException $e) {
    echo "Конфликт ревизий: " . $e->getMessage();
} catch (Exception $e) {
    echo "Общая ошибка: " . $e->getMessage();
}

// === ОБРАБОТКА КОНФЛИКТОВ РЕВИЗИЙ (409) ===

use PHPOnCouch\Exceptions\CouchConflictException;

try {
    $doc = $client->getDoc('doc_id');
    $doc->field = "new value";
    $client->storeDoc($doc);
} catch (CouchConflictException $e) {
    // Конфликт — документ был изменён кем-то другим
    $latestDoc = $client->getDoc('doc_id');
    // Решаем конфликт: объединяем изменения или перезаписываем
    $doc->_rev = $latestDoc->_rev;
    $client->storeDoc($doc);
}

9. Полные примеры кода
Пример 1: Полный CRUD цикл

use PHPOnCouch\CouchClient;
use PHPOnCouch\CouchDocument;

$client = new CouchClient('http://localhost:5984', 'blog');

// Создание БД если не существует
if (!$client->databaseExists()) {
    $client->createDatabase();
}

// CREATE — через CouchDocument
$post = new CouchDocument($client);
$post->set([
    'type' => 'post',
    'title' => 'Hello World',
    'content' => 'This is my first post',
    'tags' => ['php', 'couchdb'],  
    'created' => date('c')
]);
$postId = $post->id();
echo "Created post: $postId\n";

// READ
$loaded = CouchDocument::getInstance($client, $postId);
echo "Title: " . $loaded->title . "\n";

// UPDATE
$loaded->title = 'Updated Hello World';
$loaded->tags[] = 'updated';

// DELETE
$loaded->setAutocommit(false);
$loaded->record(); // последнее сохранение
$client->deleteDoc($loaded);



Пример 2: Mango запросы с пагинацией

$client = new CouchClient('http://localhost:5984', 'users');

// Создание индекса для быстрых запросов
$client->createIndex(['age', 'city'], 'age_city_idx');

// Поиск пользователей старше 18 из Москвы
$selector = [
    '$and' => [
        ['age' => ['$gt' => 18]],
        ['city' => 'Moscow'],
        ['active' => ['$eq' => true]]
    ]
];

$users = $client->limit(20)
                ->skip(0)
                ->sort(['age' => 'asc'])
                ->fields(['name', 'age', 'city'])
                ->find($selector);

foreach ($users->docs as $user) {
    echo $user->name . " (" . $user->age . ")\n";
}


Пример 3: Представления и пагинация

$client = new CouchClient('http://localhost:5984', 'sales');

// Представление с ключом [год, месяц, день]
$result = $client->startkey([2024, 1, 1])
                 ->endkey([2024, 12, 31])
                 ->reduce(true)
                 ->group_level(2)  // группировка по году и месяцу
                 ->getView('statistics', 'monthly-sales');

foreach ($result->rows as $row) {
    echo "Year-Month: " . implode('-', $row->key) . " Total: " . $row->value . "\n";
}



Пример 4: Обработка изменений в реальном времени

$client = new CouchClient('http://localhost:5984', 'notifications');

$client->continuousQuery(function($line, $client) {
    $data = json_decode($line);
    if ($data && isset($data->id)) {
        $doc = $client->getDoc($data->id);
        echo "New/updated document: " . $doc->title . "\n";
        
        // Отправка уведомления
        // sendNotification($doc);
    }
    return true; // продолжать слушать
}, 'GET', '/notifications/_changes?feed=continuous&since=now&include_docs=true');


Пример 4.1: Различные типы запросов к _changes

// === ОБЫЧНЫЙ ЗАПРОС ===
$changes = $client->getChanges(['since' => 'now', 'limit' => 10]);

// === С ПОЛНЫМИ ДОКУМЕНТАМИ ===
$changes = $client->include_docs(true)->getChanges();

// === С СИНХРОНИЗАЦИЕЙ С КОНКРЕТНОЙ РЕВИЗИИ ===
$since = '5-abc123...';
$changes = $client->since($since)->getChanges();

// === ФИЛЬТР ПО ID ===
$changes = $client->filter('_doc_ids')
                 ->queryParams(['doc_ids' => json_encode(['id1', 'id2'])])
                 ->getChanges();



Пример 5: Полный рабочий класс с обработкой ошибок


class BlogService
{
    private $client;
    
    public function __construct($dsn, $dbName)
    {
        $this->client = new CouchClient($dsn, $dbName);
        $this->ensureDatabase();
    }
    
    private function ensureDatabase()
    {
        if (!$this->client->databaseExists()) {
            $this->client->createDatabase();
            $this->createDesignDocuments();
        }
    }
    
    private function createDesignDocuments()
    {
        $design = new stdClass();
        $design->_id = '_design/blog';
        $design->views = [
            'by_date' => [
                'map' => 'function(doc) { if(doc.type === "post") emit(doc.created, doc); }'
            ],
            'by_tag' => [
                'map' => 'function(doc) { if(doc.type === "post" && doc.tags) { doc.tags.forEach(function(tag) { emit(tag, 1); }); } }',
                'reduce' => '_sum'
            ]
        ];
        $this->client->storeDoc($design);
    }
    
    public function createPost($title, $content, array $tags)
    {
        $doc = new CouchDocument($this->client);
        $doc->set([
            'type' => 'post',
            'title' => $title,
            'content' => $content,
            'tags' => $tags,
            'created' => date('c'),
            'comments' => []
        ]);
        return $doc->id();
    }
    
    public function getRecentPosts($limit = 10)
    {
        return $this->client->limit($limit)
                            ->descending(true)
                            ->include_docs(true)
                            ->getView('blog', 'by_date');
    }
    
    public function addComment($postId, $author, $text)
    {
        try {
            $doc = CouchDocument::getInstance($this->client, $postId);
            $comment = [
                'id' => uniqid(),
                'author' => $author,
                'text' => $text,
                'created' => date('c')
            ];
            $comments = $doc->comments ?? [];
            $comments[] = $comment;
            $doc->comments = $comments;
            return $comment['id'];
        } catch (CouchNotFoundException $e) {
            throw new \Exception("Post not found: $postId");
        }
    }
}
?>
