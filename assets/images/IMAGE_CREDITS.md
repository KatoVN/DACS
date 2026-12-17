# FoodieAI image credits

The food photographs used by the demo catalog are loaded from Pexels CDN URLs stored in `database/update_food_images_stage3.sql` (and can also be imported after `seed.sql`). The Pexels pages identify these images as free-to-use photos. The site keeps `food-placeholder.svg` as a local fallback when the network is unavailable.

| Demo use | Photographer | Pexels photo |
|---|---|---|
| Phở bò / noodle soup | UNDO KIM | https://www.pexels.com/photo/delicious-vietnamese-pho-with-chopsticks-34683319/ |
| Cơm tấm | Anh Nguyen | https://www.pexels.com/photo/traditional-vietnamese-meal-with-rice-and-grilled-pork-33999512/ |
| Bún chả / grilled pork noodles | UNDO KIM | https://www.pexels.com/photo/vietnamese-grilled-pork-with-noodles-on-rustic-table-34888273/ |
| Mì Quảng gà illustration | Long Nguyễn Đức | https://www.pexels.com/photo/pho-ga-soup-with-chicken-and-rice-noodles-16547243/ |
| Gỏi cuốn | Quang Nguyen Vinh | https://www.pexels.com/photo/top-view-photo-of-food-2138542/ |

These are remote image URLs, not bundled image binaries. An Internet connection is required to load the original photographs. The local SVG placeholder is displayed automatically if an image request fails.
