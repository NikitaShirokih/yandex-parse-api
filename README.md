# Яндекс.Отзывы

Сервис для парсинга и отображения отзывов с Яндекс.Карт.

## Стек

- **Backend:** Laravel, PHP 8.3, MySQL 8, Redis 7
- **Frontend:** Vue 3, Vite, Tailwind CSS
- **Парсер:** Node.js, Puppeteer
- **Инфраструктура:** Docker, Docker Compose

## Установка

### Требования
- Docker >= 24
- Docker Compose >= 2
- Make

### Запуск

```bash
git clone <repo-url>
cd yandex-reviews
cp .env.example .env        # заполнить переменные
make up

Креды:
Email: admin@example.com
Пароль: password

p/s: парсинг идет какое-то время

Чтобы доработал: Retry-очередь — повторные попытки при падении парсера
Тесты — Feature-тесты Laravel + unit-тесты парсера
Экспорт — выгрузка отзывов в CSV
Ai анализ отзывов - интеграция с Yandex/Giga/DeepSeek(лучше giga т.к много токенов для 1 юзера)) )
