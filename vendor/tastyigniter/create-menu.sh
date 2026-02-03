#!/bin/bash

TOKEN="1|OvbeDb7HdrUn4TaIch1hwCqShGUuLg9mEYTtCWWM49WWAiv9ogHGb5CIygmx7veFbtHvTKrxHHXP6Zos"
CATEGORY_ID=20
URL="https://pragmadevs.com/api/menus"

declare -A items=(
  [crepeNature]="Crêpe Nature:10.00"
  [crepeNutella]="Crêpe Nutella:23.00"
  [crepeNutellaBanane]="Crêpe Nutella Banane:25.00"
  [crepeNutellaFruitSec]="Crêpe Nutella Fruit Sec:25.00"
  [crepeOreo]="Crêpe Oreo:23.00"
  [crepeLotus]="Crêpe Lotus:23.00"
  [crepePistache]="Crêpe Pistache:25.00"
  [crepeCaramel]="Crêpe Caramel:20.00"
  [crepeKids]="Crêpe Kids:20.00"
  [crepeChocolatCookies]="Crêpe Chocolat Cookies:23.00"
  [crepeAmlou]="Crêpe Amlou:23.00"
)

for key in "${!items[@]}"
do
  entry="${items[$key]}"
  name="${entry%%:*}"
  price="${entry##*:}"

  curl -X POST "$URL" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d "{
    \"menu_name\": \"$name\",
    \"menu_description\": \"\",
    \"menu_price\": $price,
    \"minimum_qty\": 1,
    \"menu_status\": true,
    \"menu_priority\": 0,
    \"order_restriction\": null,
    \"categories\": [$CATEGORY_ID],
    \"locations\": [1]
  }"
done
