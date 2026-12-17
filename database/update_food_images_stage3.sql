-- FoodieAI - Giai doan 3
-- Cap nhat mot so anh minh hoa mon an sau khi import database va seed.
-- Anh duoc phuc vu tu Pexels CDN; can ket noi Internet de hien thi anh that.
-- Neu khong tai duoc anh, giao dien tu dong dung food-placeholder.svg.

USE `foodieai_db`;

UPDATE `foods`
SET `image` = CASE `id`
    WHEN 1 THEN 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg'
    WHEN 2 THEN 'https://images.pexels.com/photos/33999512/pexels-photo-33999512.png?cs=srgb&dl=pexels-anh-nguyen-517648218-33999512.jpg&fm=jpg'
    WHEN 3 THEN 'https://images.pexels.com/photos/34888273/pexels-photo-34888273.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34888273.jpg&fm=jpg'
    WHEN 9 THEN 'https://images.pexels.com/photos/16547243/pexels-photo-16547243.jpeg?cs=srgb&dl=pexels-long-nguy-n-d-c-271237445-16547243.jpg&fm=jpg'
    WHEN 10 THEN 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg'
    WHEN 11 THEN 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg'
    WHEN 12 THEN 'https://images.pexels.com/photos/34683319/pexels-photo-34683319.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34683319.jpg&fm=jpg'
    WHEN 21 THEN 'https://images.pexels.com/photos/2138542/pexels-photo-2138542.jpeg?cs=srgb&dl=pexels-quang-nguyen-vinh-222549-2138542.jpg&fm=jpg'
    WHEN 23 THEN 'https://images.pexels.com/photos/34888273/pexels-photo-34888273.jpeg?cs=srgb&dl=pexels-undo-kim-2153633398-34888273.jpg&fm=jpg'
    ELSE `image`
END
WHERE `id` IN (1, 2, 3, 9, 10, 11, 12, 21, 23);
