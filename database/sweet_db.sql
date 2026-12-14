-- SweetCrumbs Bakery - demo database
-- Create a database named sweet_db, then import this file.
-- Default admin login: admin@sweetcrumbs.com / Admin@123


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(100) NOT NULL,
  `admin_email` varchar(100) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  `status` enum('active','deactive') NOT NULL DEFAULT 'active',
  `is_online` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (1,'Admin','admin@sweetcrumbs.com','$2y$10$mDvnYFuyBLsNDzwwYFjZz.3Y/Vdxrh/vqsgdDgl9Njh7X0zKsiJja','active',0);
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `price` decimal(10,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `user_id` (`user_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cart` WRITE;
/*!40000 ALTER TABLE `cart` DISABLE KEYS */;
/*!40000 ALTER TABLE `cart` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `category_image` varchar(255) DEFAULT NULL,
  `category_price` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (24,'Cakes','1787318148_Mini-Chocolate-Cake-5-735x1103.jpg',0),(25,'Pastries','1787318259_image-624822-1748505974.jpeg',0),(26,'Gift Hampers','1787318312_dottedi_High_tasters_Hamper.jpg',0),(27,'Chocolate Bowls','1787318408_images (1).jpg',0),(28,'Cookies','1787318503_top-view-chocolate-cookies_23-2148628348.jpg',0),(29,'Breads','1787318610_images (2).jpg',0);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contact`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `number` varchar(20) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contact` WRITE;
/*!40000 ALTER TABLE `contact` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coupon_usage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupon_usage` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `used_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coupon_usage` WRITE;
/*!40000 ALTER TABLE `coupon_usage` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupon_usage` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `offer_name` varchar(100) NOT NULL,
  `discount_type` varchar(20) NOT NULL DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_order_value` decimal(10,2) DEFAULT 0.00,
  `offer_type` varchar(30) DEFAULT 'coupon',
  `max_uses_per_user` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,'SWEET10','10% Off First Order','percentage',10.00,200.00,'coupon',1,1,'2026-10-06 16:12:09'),(2,'BAKERY20','20% Off Festive Delight','percentage',20.00,500.00,'coupon',1,1,'2026-10-06 16:12:09'),(3,'FLAT100','Flat ₹100 Off','flat',100.00,600.00,'coupon',1,1,'2026-10-06 16:12:09');
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `delivery_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `delivery_areas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pincode` varchar(10) NOT NULL,
  `area_name` varchar(100) DEFAULT '',
  `delivery_charge` decimal(10,2) DEFAULT 0.00,
  `estimated_time` varchar(50) DEFAULT '45 mins',
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pincode` (`pincode`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `delivery_areas` WRITE;
/*!40000 ALTER TABLE `delivery_areas` DISABLE KEYS */;
INSERT INTO `delivery_areas` VALUES (1,'360001','Kalavad Road, Rajkot',0.00,'30-45 mins',1),(2,'360002','Raiya Road, Rajkot',0.00,'30-45 mins',1),(3,'360003','University Road, Rajkot',0.00,'30-45 mins',1),(4,'360004','Mavdi Plot, Rajkot',0.00,'40-50 mins',1),(5,'360005','Airport Road, Rajkot',0.00,'30-40 mins',1);
/*!40000 ALTER TABLE `delivery_areas` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `delivery_date` date DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_status` varchar(20) DEFAULT 'Pending',
  `order_status` varchar(50) DEFAULT 'Pending',
  `delivery_address` text DEFAULT NULL,
  `cake_message` varchar(255) DEFAULT NULL,
  `weight` varchar(50) DEFAULT NULL,
  `add_ons` varchar(255) DEFAULT NULL,
  `add_ons_charge` decimal(10,2) DEFAULT 0.00,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `delivery_charge` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `coupon_code` varchar(50) DEFAULT NULL,
  `discount_type` varchar(30) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT 0.00,
  `rejection_reason` text DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `order_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order` WRITE;
/*!40000 ALTER TABLE `order` DISABLE KEYS */;
/*!40000 ALTER TABLE `order` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_status_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `previous_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `changed_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_status_history` WRITE;
/*!40000 ALTER TABLE `order_status_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_status_history` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_description` longtext DEFAULT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `offer_price` decimal(10,2) DEFAULT NULL,
  `product_flavour` varchar(50) DEFAULT NULL,
  `product_weight` varchar(50) DEFAULT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `product_size` varchar(255) DEFAULT '',
  `stock_quantity` int(11) NOT NULL DEFAULT 10,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `stock` int(11) DEFAULT 10,
  `low_stock_threshold` int(11) DEFAULT 2,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`product_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `product_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `product` WRITE;
/*!40000 ALTER TABLE `product` DISABLE KEYS */;
INSERT INTO `product` VALUES (15,24,'Divine Almond Truffle Cake','The Divine Almond Truffle Cake is a heavenly creation that marries the rich, deep flavors of chocolate with the aromatic nuttiness of almonds.',599.00,NULL,NULL,NULL,'1787318870_Divine_Almond_Truffle_Cake_5cf62d84-38a0-4fbc-b641-b6394c479f10.jpg','',10,1,1,10,2,1),(16,24,'Fruits & Sprinkles Vanilla Cake','The Fruits & Sprinkles Vanilla Cake is a soft, fluffy vanilla sponge cake layered with smooth whipped cream, topped with fresh mixed fruits.',540.00,NULL,NULL,NULL,'1787319401_51HCGPsGLiL._AC_UF894,1000_QL80_.jpg','',10,1,1,10,2,1),(17,24,'Red Velvet Cake','A heart-shaped red velvet cake is a soft, moist cake with a rich crimson color and a light cocoa flavor.',699.00,NULL,NULL,NULL,'1787319830_WhatsApp Image 2026-08-05 at 11.59.23 AM (11).jpeg','',10,1,1,10,2,1),(18,24,'Black Forest Cake','A Black Forest cake is a rich dessert made of soft chocolate sponge layers, sweet whipped cream, and juicy cherries.',560.00,NULL,NULL,NULL,'1787319999_WhatsApp Image 2026-08-05 at 11.59.23 AM (19).jpeg','',10,1,1,10,2,1),(19,24,'Crunchy Butterscotch Bliss Cake','The Crunchy Butterscotch Bliss Cake is a popular cream-based confection known for its balance of velvety smooth frosting.',800.00,NULL,NULL,NULL,'1787320125_crunchy-butterscotch-bliss-cake-cake5125butt-A.jpg','',10,0,1,10,2,1),(20,24,'Strawberry Cheese Cake','Crafted with a rich, creamy cheesecake filling on a buttery biscuit base and topped with fresh, juicy strawberries.',800.00,NULL,NULL,NULL,'1787382074_philadelphia-3-step-cheesecake-jpg.jpg','',10,1,1,10,2,1),(21,27,'Classic Chocolate Bowl','A classic chocolate bowl refers to an edible dessert shell made of hardened dark or milk chocolate.',500.00,NULL,NULL,NULL,'1787320924_WhatsApp Image 2026-08-05 at 11.59.22 AM (3).jpeg','',10,0,1,10,2,1),(22,27,'Dry Fruit Chocolate Bowl','A dry fruit chocolate bowl features an edible solid chocolate cup filled with premium roasted nuts.',699.00,NULL,NULL,NULL,'1787321004_WhatsApp Image 2026-08-05 at 11.59.23 AM (21).jpeg','',10,0,1,10,2,1),(23,27,'Nutty Brown Chocolate Bowl','Decadent dessert served in an edible bowl, featuring a rich fudge or brownie base made with nutty brown butter.',850.00,NULL,NULL,NULL,'1787321076_WhatsApp Image 2026-08-05 at 11.59.23 AM (3).jpeg','',10,0,1,10,2,1),(24,27,'Cookies Chocolate Chips Bowl','Edible cup-shaped dessert made by baking chocolate chip cookie dough studded with melted chocolate chips.',800.00,NULL,NULL,NULL,'1787321242_WhatsApp Image 2026-08-05 at 11.59.23 AM (5).jpeg','',10,0,1,10,2,1),(25,27,'Fruity Chocolate Bowl','Vibrant dessert featuring fresh chopped fruits served inside a solid, edible dark chocolate shell.',300.00,NULL,NULL,NULL,'1787321351_images (5).jpg','',10,0,1,10,2,1),(26,27,'Chocolate Acai Bowl','Thick, nutrient-dense smoothie base made by blending frozen acai puree, cocoa powder, and fresh berries.',600.00,NULL,NULL,NULL,'1787321485_images (6).jpg','',10,0,1,10,2,1),(27,26,'Sweet Celebration Hamper','Curated gift package filled with an assortment of premium treats, chocolates, and traditional confections.',999.00,NULL,NULL,NULL,'1787321575_WhatsApp Image 2026-08-05 at 11.59.23 AM (10).jpeg','',10,0,1,10,2,1),(28,26,'Premium Delight Hamper','Luxurious gift package featuring handpicked dry fruits, gourmet treats, and artisanal sweets.',1299.00,NULL,NULL,NULL,'1787321789_WhatsApp Image 2026-08-05 at 11.59.23 AM (9).jpeg','',10,0,1,10,2,1),(29,26,'Chocolate Lovers Hamper','Curated gift assortment featuring rich artisanal bars, crunchy chocolate-coated dragees, and fudgy treats.',800.00,NULL,NULL,NULL,'1787321903_WhatsApp Image 2026-08-05 at 11.59.23 AM (14).jpeg','',10,0,1,10,2,1),(30,26,'Mini Chocolate Basket','Compact, decorative gift hamper filled with an assortment of bite-sized or regular chocolates.',999.00,NULL,NULL,NULL,'1787321993_WhatsApp Image 2026-08-05 at 11.59.22 AM (4).jpeg','',10,0,1,10,2,1),(31,26,'Luxury Bakery Hamper','Premium gift box filled with high-end, freshly baked goods like artisanal cookies, rich brownies, and tea cakes.',1700.00,NULL,NULL,NULL,'1787322061_WhatsApp Image 2026-08-05 at 11.59.23 AM (4).jpeg','',10,0,1,10,2,1),(32,26,'Simply Majestic Hamper','Beautifully decorated gift hamper basket filled with chocolates, snacks, and treats.',1200.00,NULL,NULL,NULL,'1787322219_WhatsApp Image 2026-08-05 at 11.59.23 AM (23).jpeg','',10,0,1,10,2,1),(33,29,'Classic White Bread','Soft, light-textured loaf made from refined wheat flour, yeast, sugar, and fresh ingredients.',80.00,NULL,NULL,NULL,'1787808810_White_Sandwich_Bread_Loaf_35.jpg','',10,0,1,10,2,1),(34,29,'Brown Bread','Nutritious whole wheat bread with a tender crumb, perfect for daily breakfast toasts.',95.00,NULL,NULL,NULL,'1787808902_13BROWN-BREADrex-pglc-videoSixteenByNineJumbo1600.jpg','',10,0,1,10,2,1),(35,29,'Garlic Bread','Popular baked side dish made from crusty bread topped with a savory blend of garlic butter and herbs.',120.00,NULL,NULL,NULL,'1787809252_classic_garlic_bread_84954_16x9.jpg','',10,0,1,10,2,1),(36,29,'French Baguette','Long, thin loaf of artisanal bread known for its crisp golden crust and soft, airy interior.',150.00,NULL,NULL,NULL,'1787809057_images (10).jpg','',10,0,1,10,2,1),(37,29,'Multigrain Bread','Healthy loaf crafted with a wholesome blend of multi-grains and seeds.',140.00,NULL,NULL,NULL,'1787809169_10185904086_854a1a4abf_z.jpg','',10,0,1,10,2,1),(38,29,'Cheese Bread','Savory baked bread combined with melted cheddar and mozzarella cheese.',170.00,NULL,NULL,NULL,'1787809241_best-cheese-bread-recipe-001.jpg','',10,0,1,10,2,1),(39,25,'Chocolate Danish','Rich, flaky, and buttery sweet yeast-laminated dough treat filled with velvety chocolate.',149.00,NULL,NULL,NULL,'1787809407_WhatsApp Image 2026-08-05 at 11.59.22 AM.jpeg','',10,0,1,10,2,1),(40,25,'Strawberry Pastry','Light, sweet dessert made with soft sponge cake layered with fresh cream and strawberry jam.',129.00,NULL,NULL,NULL,'1787809487_WhatsApp Image 2026-08-05 at 11.59.22 AM (2).jpeg','',10,0,1,10,2,1),(41,25,'Black Forest Pastry','Individual slice featuring alternating layers of moist chocolate sponge cake, whipped cream, and cherries.',139.00,NULL,NULL,NULL,'1787809546_WhatsApp Image 2026-08-05 at 11.59.23 AM (1).jpeg','',10,0,1,10,2,1),(42,25,'Pineapple Pastry','Classic bakery-style pineapple pastry made of soft vanilla sponge cake layered with whipped cream and crushed pineapple.',119.00,NULL,NULL,NULL,'1787809600_WhatsApp Image 2026-08-05 at 11.59.23 AM (15).jpeg','',10,0,1,10,2,1),(43,25,'Blueberry Pastry','Sweet, juicy baked treat featuring rich blueberry flavor, layered with soft sponge and cream.',149.00,NULL,NULL,NULL,'1787809711_WhatsApp Image 2026-08-05 at 11.59.23 AM (2).jpeg','',10,0,1,10,2,1),(44,25,'Red Velvet Pastry','Single-serving dessert made with soft cocoa-infused red sponge cake layered with tangy cream cheese frosting.',159.00,NULL,NULL,NULL,'1787809754_WhatsApp Image 2026-08-05 at 11.59.23 AM (16).jpeg','',10,0,1,10,2,1),(45,28,'Chocolate Chip Cookies','Classic drop cookies made from real butter, brown sugar, vanilla, and chocolate chips.',150.00,NULL,NULL,NULL,'1787997558_5b069c3ed2feea79377014f6766fcd49_Original_NTH_Chocolate_Chip_Cookie_1080_850.jpg','',10,0,1,10,2,1),(46,28,'Oatmeal Chocolate Chip Cookies','Hearty baked treats combining chewy rolled oats with rich, melting pockets of chocolate chips.',100.00,NULL,NULL,NULL,'1787997076_oatmeal-chocolate-chip-cookies.jpg','',10,0,1,10,2,1),(47,28,'Butter Cookies','Simple, crisp baked sweets made primarily from fresh butter, flour, and sugar.',250.00,NULL,NULL,NULL,'1787997167_images (7).jpg','',10,0,1,10,2,1),(48,28,'Fried Oreo Cookies','Deep-fried Oreos made by dipping chocolate sandwich cookies into sweet batter and frying until golden.',150.00,NULL,NULL,NULL,'1787997249_20241126-SEA-Fried-Oreos-MorganHuntGlaze-Hero2-24-76994c9952ab477a8b7253c03bdc096d.jpg','',10,0,1,10,2,1),(49,28,'Crumble Cookies','Popular gourmet cookies baked fresh with soft centers and rich toppings.',230.00,NULL,NULL,NULL,'1787997309_crumbl-cookies_780x520_wm.jpg','',10,0,1,10,2,1),(50,28,'Samoa Cookies','Shortbread base covered in caramel and toasted coconut, striped and dipped in dark chocolate.',300.00,NULL,NULL,NULL,'1787997463_images (9).jpg','',10,0,1,10,2,1);
/*!40000 ALTER TABLE `product` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(100) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `user_number` varchar(15) NOT NULL,
  `user_password` varchar(255) NOT NULL,
  `user_address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `is_subscribed_newsletter` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username_email` (`user_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user` WRITE;
/*!40000 ALTER TABLE `user` DISABLE KEYS */;
/*!40000 ALTER TABLE `user` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

