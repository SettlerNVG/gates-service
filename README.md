# Gates Service

Laravel сервис для индексации блоков Ethereum Sepolia и вывода средств.

## Установка

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Настройте `.env`:
```env
DB_DATABASE=gates_service
WALLET_SERVICE_URL=http://127.0.0.1:8000
ETHEREUM_SEPOLIA_RPC=https://sepolia.infura.io/v3/ваш_ключ
USDC_SEPOLIA_CONTRACT=0x1c7D4B196Cb0C7B01d743Fbc6116a902379C7238
```

```bash
mysql -u root -p -e "CREATE DATABASE gates_service"
php artisan migrate
php artisan db:seed
php artisan serve
```

## Использование

### 1. Создать адрес

Получите адрес из Go сервиса и сохраните в БД:

```php
php artisan tinker

>>> \App\Models\Address::create([
...   'gate_id' => 1,
...   'account' => 0,
...   'change' => 0,
...   'address_index' => 0,
...   'address' => '0x...'
... ]);
```

### 2. Индексация блоков

```bash
php artisan blockchain:index --base_gate=eth_sepolia
```

Сканирует блоки и находит входящие ETH и ERC20 переводы на наши адреса.

### 3. Вывод средств

```bash
curl -X POST http://localhost:8000/api/withdrawals \
  -H "Content-Type: application/json" \
  -d '{
    "asset_gate": "eth_sepolia",
    "to_address": "0x...",
    "amount": "0.001"
  }'
```

## Архитектура

**Gates** - две записи в БД:
- `eth_sepolia` - BASE gate (сеть) + NATIVE asset (ETH)
- `usdc_sepolia` - ASSET gate (токен USDC), parent_gate_id = 1

**Адреса** создаются для BASE gate.
**Депозиты/выводы** создаются для ASSET gate.

## Что реализовано

**Индексация:**
- Сканирует блоки через RPC
- Находит ETH транзакции где `to` = наш адрес
- Находит ERC20 Transfer события где `to` = наш адрес
- Уникальность по (asset_gate_id, tx_hash, log_index)
- Обрабатывает реорганизации через проверку parent_hash

**Вывод:**
- Валидирует адрес через Go сервис
- Конвертирует amount в base units через bcmath (не float)
- Формирует tx_params:
  - ETH: `to = адрес, value = amount, data = 0x`
  - ERC20: `to = контракт, value = 0, data = transfer(адрес, amount)`
- Подписывает через Go сервис
- Отправляет через RPC BASE gate
- Возвращает: id, asset_gate, amount, amount_base_units, status, tx_hash

**База данных:**
- gates (2 записи)
- addresses (наши адреса)
- deposits (входящие)
- withdrawals (исходящие)
- indexed_blocks (прогресс индексации)
