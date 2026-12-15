# WORMIX LOCAL SERVER API

## Install
```shell
composer install
php artisan key:generate
php artisan migrate
php artisan game:init
```

## Base configuration
Base configuration is [wormix.php](./config/wormix.php)

## Api documentation
Postman API file is [wormix.postman_collection.json](./resources/api/wormix.postman_collection.json)

## Files in resources/game
* [achievements.json](./resources/game/achievements.json) - achievement thresholds, points and currency awards
* [achievement_bonus_items.json](./resources/game/achievement_bonus_items.json) - selectable achievement bonus items
* [gifts.json](./resources/game/gifts.json) - login sequence gifts
* [hats.json ](./resources/game/gifts.json)- array of game hats
* [items.messages_ru.xml](./resources/game/items.messages_ru.xml) - canonical names of items
* [level_awards.json](./resources/game/level_awards.json) - awards for level up
* [missions_awards.json](./resources/game/missions_awards.json) - awards for mission completed
* [names.json](./resources/game/names.json) - bot names array for random generation
* [races.json](./resources/game/races.json) - game races config
* [recipes.json](./resources/game/recipes.json) - game craft recipes config
* [weapons.json](./resources/game/weapons.json) - game weapons config
* [weapons_start.json](./resources/game/weapons_start.json) - starter weapons ids
