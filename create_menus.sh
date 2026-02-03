#!/bin/bash

TOKEN="1|OvbeDb7HdrUn4TaIch1hwCqShGUuLg9mEYTtCWWM49WWAiv9ogHGb5CIygmx7veFbtHvTKrxHHXP6Zos"
CATEGORY_ID=17
URL="https://pragmadevs.com/api/menus"

declare -A items=(
  [gaufreBatonnetsPistache]="Gaufre Batonnets Pistache:13.00"
  [gaufreBatonnetsNutellaNoisette]="Gaufre Batonnets Nutella Noisette:13.00"
  [gaufreBatonnetsLotus]="Gaufre Batonnets Lotus:13.00"
  [gaufreBatonnetsChocolat]="Gaufre Batonnets Chocolat:9.00"
  [gaufreBatonnetsCaramel]="Gaufre Batonnets Caramel:9.00"
  [gaufreBatonnetsCheesecakeFramboise]="Gaufre Batonnets Cheesecake Framboise:11.00"
  [gaufreBatonnetsChocolatCookies]="Gaufre Batonnets Chocolat Cookies:11.00"
  [gaufreBatonnetsOreo]="Gaufre Batonnets Oreo:11.00"
  [gaufreBatonnetsMielFruitSec]="Gaufre Batonnets Miel Fruit Sec:11.00"
  [gaufreBatonnetsKids]="Gaufre Batonnets Kids:9.00"
  [gaufreBatonnetsAmlou]="Gaufre Batonnets Amlou:13.00"
  [gaufreBatonnetsNoisette]="Gaufre Batonnets Noisette:13.00"
  [gaufreBatonnetsBanane]="Gaufre Batonnets Banane:13.00"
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
