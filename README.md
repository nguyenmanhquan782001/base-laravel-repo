# Base Laravel Repository

Bo source nay la mot Laravel API base duoc to chuc theo huong:

`Controller -> Request -> Service -> Repository -> Model -> Resource -> JSON Response`

Muc tieu cua repo la cung cap san:

- Cau truc Repository Pattern de tai su dung
- JSON response format thong nhat
- Validation/authorization format thong nhat cho API
- Search, filter, order, paginate co san
- Service layer de xu ly business logic
- Queue mail de khong block request
- File upload helper dung chung
- Test mau cho API

## 1. Yeu cau moi truong

- PHP `^8.2`
- Laravel `^12`
- Composer
- Database MySQL hoac SQLite

## 2. Cai dat va chay project

### Cai dat dependency

```bash
composer install
```

### Tao file moi truong

```bash
copy .env.example .env
php artisan key:generate
```

### Chay migrate

```bash
php artisan migrate
```

### Chay server local

```bash
php artisan serve
```

## 3. Kien truc tong quan

Repo nay chia thanh cac tang chinh:

- `routes/`: dinh nghia endpoint
- `app/Http/Requests/`: validate va authorize request
- `app/Http/Controllers/`: nhan request, goi service, tra response
- `Services/`: chua business logic
- `Repositories/`: chua logic truy van du lieu
- `app/Models/`: model Eloquent
- `app/Http/Resources/`: format du lieu tra ra API
- `app/Mail/`: mailables
- `app/Contracts/`: contracts/interfaces cho dependency inversion

Flow request hien tai:

1. Client goi API.
2. Route map vao controller.
3. Request class validate input.
4. Controller chuan hoa du lieu va goi service.
5. Service xu ly nghiep vu va goi repository.
6. Repository thao tac voi model/query builder.
7. Resource format du lieu.
8. Controller tra JSON response theo format chung.

## 4. Repository Pattern trong source nay

### 4.1 Muc dich

Repository Pattern trong repo nay dung de tach rieng:

- HTTP concern: request, controller, response
- Business concern: service
- Data access concern: repository

Loi ich:

- Controller mong va de doc
- Query logic tap trung
- Dung lai duoc cho nhieu module
- De test va de mo rong

### 4.2 Cac lop nen

#### `BaseRepository`

File: `Repositories/BaseRepository.php`

Day la lop nen chua phan lon thao tac CRUD/query dung chung:

- `paginate()`
- `paginateQuery()`
- `all()`
- `allSelect()`
- `create()`
- `firstOrCreate()`
- `updateOrCreate()`
- `find()`
- `findOrFail()`
- `update()`
- `updateList()`
- `delete()`
- `getFirst()`
- `exists()`
- `getSum()`
- `getCount()`
- `insertOrUpdate()`

Ngoai ra no ho tro:

- Resolve model qua container
- Hook mo rong:
  - `beforeAllQuery()`
  - `beforeFind()`
  - `beforeCreate()`
  - `afterCreate()`
  - `beforeUpdate()`
  - `afterUpdate()`
  - `beforeDelete()`
  - `afterDelete()`

#### `BaseService`

File: `Services/BaseService.php`

Day la tang trung gian giua controller va repository:

- Resolve repository qua container
- Cung cap cac ham CRUD/query goi lai repository
- Co `transaction()` de bao ve nghiep vu nhieu buoc
- Tich hop `HandlesFileUploads` de upload file dung chung

#### `BaseRepositoryInterface`

File: `Interfaces/Repositories/BaseRepositoryInterface.php`

Contract cho repository, giup service phu thuoc vao abstraction thay vi implementation cu the.

### 4.3 User module dang dung pattern nay nhu the nao

#### Route

File: `routes/api.php`

- `GET /api/v1/users`
- `POST /api/v1/users`

#### Controller

File: `app/Http/Controllers/UserController.php`

Controller chi lam cac viec:

- Nhan request da validate
- Chuan hoa `filters`, `orders`, `keyword`, `per_page`
- Goi `UserService`
- Tra `UserResource`

#### Service

File: `Services/UserService.php`

`UserService`:

- Ke thua `BaseService`
- Khai bao repository qua `UserRepositoryInterface`
- Xu ly nghiep vu `createUser()`
- Tao user trong transaction
- Goi mailer de queue welcome email

#### Repository

File: `Repositories/UserRepository.php`

`UserRepository` cau hinh rieng cho model `User`:

- `modelClass = User::class`
- `searchableFields = ['id', 'name', 'email']`
- `fieldFilter = ['name', 'email']`
- `fieldOrder = ['id', 'name', 'email', 'created_at']`

## 5. Search, filter, order, paginate

### 5.1 Co che search

File: `Repositories/Concerns/HandlesSearch.php`

Repo nay ho tro 2 nhom:

- `filters`: loc theo field cu the
- `keyword`: tim kiem tong quat tren nhieu field

Format search:

```php
[
    'filters' => [
        'name' => 'John',
        'email' => 'john@example.com',
    ],
    'keyword' => 'john',
]
```

### 5.2 Hanh vi hien tai

- `name` va `email` trong `filters` hien dang la so sanh chinh xac
- `keyword` tim theo `LIKE` tren cac field trong `fieldFilter`

Vi du:

```http
GET /api/v1/users?name=John
GET /api/v1/users?email=john@example.com
GET /api/v1/users?keyword=john
```

Neu gui ca `name`, `email`, `keyword` thi query se co logic:

```text
name = ...
AND email = ...
AND (name LIKE %keyword% OR email LIKE %keyword%)
```

### 5.3 Operator filter

`HandlesSearch` con ho tro filter nang cao:

```php
[
    'status' => ['operator' => 'IN', 'value' => ['active', 'pending']],
]
```

Cac operator duoc ho tro:

- `=`
- `!=`
- `<>`
- `<`
- `<=`
- `>`
- `>=`
- `IN`
- `NOT IN`
- `IS NULL`
- `IS NOT NULL`
- `LIKE`
- `NOT LIKE`

### 5.4 Ordering

File: `Repositories/Concerns/HandlesOrdering.php`

Sort chi duoc phep tren whitelist field cua repository.

User module hien tai ho tro:

- `id`
- `name`
- `email`
- `created_at`

Vi du:

```http
GET /api/v1/users?sort_by=id&sort_dir=asc
```

### 5.5 Pagination

Mac dinh project ho tro:

- `10`
- `20`
- `50`
- `100`

Vi du:

```http
GET /api/v1/users?page=1&per_page=10
```

## 6. Request validation va authorization

### `BaseApiRequest`

File: `app/Http/Requests/BaseApiRequest.php`

Chuc nang:

- Chuan hoa `authorize()` qua `authorizeRequest()`
- Chuan hoa loi validation ve JSON
- Chuan hoa loi authorization ve JSON

Format loi validation:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "field": ["..."]
  }
}
```

### Request hien co

- `AuthRequest`
- `UserIndexRequest`
- `UserStoreRequest`

#### `UserIndexRequest`

Dung cho API danh sach user:

- `name`
- `email`
- `keyword`
- `sort_by`
- `sort_dir`
- `per_page`

#### `UserStoreRequest`

Dung cho API tao user:

- `name`: required
- `email`: required, email, unique
- `password`: required, min 6

## 7. JSON response format

### Base controller

File: `app/Http/Controllers/Controller.php`

Ham dung chung:

- `ok()`
- `created()`
- `noContent()`
- `error()`
- `respond()`

### Format thanh cong

```json
{
  "success": true,
  "message": "Success",
  "data": {}
}
```

### Format loi

```json
{
  "success": false,
  "message": "Request failed."
}
```

## 8. Resource layer

### `BaseApiResource`

File: `app/Http/Resources/BaseApiResource.php`

- Bo wrapper `data` mac dinh cua Laravel resource
- Chuan hoa collection dung `BaseApiCollection`

### `BaseApiCollection`

File: `app/Http/Resources/BaseApiCollection.php`

Format collection:

```json
{
  "items": [],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 1,
    "from": 1,
    "to": 1,
    "path": "..."
  },
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": null
  }
}
```

### `UserResource`

File: `app/Http/Resources/UserResource.php`

Chi expose:

- `id`
- `name`
- `email`
- `email_verified_at`
- `created_at`
- `updated_at`

## 9. Exception handling toan cuc cho API

File: `bootstrap/app.php`

Project da custom JSON exception handler cho API.

Cac loi da duoc xu ly:

- `ValidationException`
- `AuthenticationException`
- `AuthorizationException`
- `ModelNotFoundException`
- `NotFoundHttpException`
- Cac HTTP exception khac
- Cac loi server 500

Muc tieu la dam bao moi loi API deu tra ve JSON thong nhat.

## 10. Tao user va gui email bang queue

### 10.1 Flow create user

Khi client goi:

```http
POST /api/v1/users
```

voi body:

```json
{
  "name": "Jane Example",
  "email": "jane@example.com",
  "password": "secret123"
}
```

Flow xay ra:

1. `UserStoreRequest` validate input.
2. `UserController@store` goi `UserService->createUser()`.
3. `UserService` tao user trong transaction.
4. Sau khi tao xong, `UserService` goi `UserWelcomeMailerInterface`.
5. `UserWelcomeMailer` queue `UserCreatedMail`.
6. Queue worker xu ly mail sau, request khong phai cho.

### 10.2 SOLID trong flow nay

#### Single Responsibility

- `UserStoreRequest`: validate input
- `UserController`: nhan request va tra response
- `UserService`: orchestration business logic
- `UserWelcomeMailer`: chuyen trach nhiem gui mail
- `UserCreatedMail`: mo ta email

#### Open/Closed

Muon doi cach gui mail, chi can thay implementation mailer.

#### Liskov Substitution

Service van hoat dong voi abstraction `UserWelcomeMailerInterface`.

#### Interface Segregation

Mailer interface nho, chi chua 1 hanh vi `send(User $user)`.

#### Dependency Inversion

`UserService` phu thuoc vao `UserWelcomeMailerInterface`, khong phu thuoc truc tiep vao facade mail.

### 10.3 Cac file lien quan

- `Services/UserService.php`
- `app/Contracts/UserWelcomeMailerInterface.php`
- `app/Services/UserWelcomeMailer.php`
- `app/Mail/UserCreatedMail.php`
- `resources/views/emails/user-created.blade.php`
- `app/Providers/AppServiceProvider.php`

## 11. Queue hoat dong nhu the nao

Project dang queue mail thay vi gui sync.

### Co che

1. Request tao user xong.
2. Mail duoc `queue(...)` thay vi `send(...)`.
3. Laravel dua job vao queue backend.
4. Worker lay job tu queue de xu ly.
5. Mail duoc gui nen ngoai request chinh.

### `UserCreatedMail`

File: `app/Mail/UserCreatedMail.php`

Mail nay:

- Implements `ShouldQueue`
- Dung `afterCommit()`
- Dung `onQueue('mail')`

Y nghia:

- Chi queue sau khi transaction DB commit thanh cong
- Dua vao queue `mail`

### Chay queue local

Kiem tra `.env`:

```env
QUEUE_CONNECTION=database
```

Tao bang jobs neu chua co:

```bash
php artisan queue:table
php artisan migrate
```

Chay worker:

```bash
php artisan queue:work --queue=mail,default
```

Hoac:

```bash
php artisan queue:listen
```

## 12. File upload dung chung

File: `app/Support/Concerns/HandlesFileUploads.php`

Trait nay dang duoc `BaseService` su dung, nen moi service con deu co the goi lai.

Ham chinh:

- `uploadFile()`
- `deleteFile()`
- `buildUploadFileName()`
- `resolveFileUrl()`

### Vi du su dung

```php
$result = $this->uploadFile(
    file: $request->file('avatar'),
    directory: 'users/avatars',
    disk: 'public',
    fileName: 'user-'.$user->id
);
```

Du lieu tra ve:

- `disk`
- `directory`
- `path`
- `file_name`
- `original_name`
- `extension`
- `mime_type`
- `size`
- `url`

## 13. API hien co

### Health check

```http
GET /api/v1/health
```

### Danh sach user

```http
GET /api/v1/users?page=1&per_page=10&sort_by=id&sort_dir=asc&keyword=alice
```

Params ho tro:

- `name`
- `email`
- `keyword`
- `sort_by`
- `sort_dir`
- `page`
- `per_page`

### Tao user

```http
POST /api/v1/users
Content-Type: application/json
```

Body:

```json
{
  "name": "Jane Example",
  "email": "jane@example.com",
  "password": "secret123"
}
```

## 14. Tests

Project hien co test cho:

- `AuthRequest`
- `GET /api/v1/users`
- validation cua `GET /api/v1/users`
- `POST /api/v1/users`
- validation cua `POST /api/v1/users`
- queue welcome mail khi tao user

Chay test:

```bash
php artisan test
```

## 15. Cach mo rong them module moi

Khi tao module moi, co the di theo flow:

1. Tao model.
2. Tao repository interface.
3. Tao repository ke thua `BaseRepository`.
4. Tao service ke thua `BaseService`.
5. Bind interface vao implementation trong `AppServiceProvider`.
6. Tao request validate.
7. Tao controller.
8. Tao resource.
9. Tao route.
10. Viet test.

### Mau cho repository moi

```php
class PostRepository extends BaseRepository implements PostRepositoryInterface
{
    protected string $modelClass = Post::class;

    protected array $searchableFields = [
        'id',
        'title',
        'status',
    ];

    protected array $fieldFilter = [
        'title',
    ];

    protected array $fieldOrder = [
        'id',
        'title',
        'created_at',
    ];
}
```

### Mau cho service moi

```php
class PostService extends BaseService
{
    protected string $repositoryClass = PostRepositoryInterface::class;
}
```

## 16. Ghi chu quan trong

- `name` va `email` hien dang la filter exact-match, khong phai `LIKE`
- `keyword` moi la search mem tren `name` va `email`
- Queue mail can worker dang chay thi moi gui that
- `BaseService` hien da co helper upload file de tai su dung
- JSON exception handler chi ap dung cho API/JSON request

## 17. File quan trong nen doc dau tien

Neu can onboard nhanh, nen doc theo thu tu:

1. `routes/api.php`
2. `app/Http/Controllers/UserController.php`
3. `app/Http/Requests/UserIndexRequest.php`
4. `app/Http/Requests/UserStoreRequest.php`
5. `Services/UserService.php`
6. `Repositories/UserRepository.php`
7. `Repositories/BaseRepository.php`
8. `Repositories/Concerns/HandlesSearch.php`
9. `app/Http/Resources/UserResource.php`
10. `bootstrap/app.php`

README nay duoc viet lai de phan anh dung source code hien tai cua repo, khong phai README mac dinh cua Laravel skeleton nua.
