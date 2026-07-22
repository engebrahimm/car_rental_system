SET NAMES utf8mb4;

INSERT INTO roles(name,name_ar,name_en) VALUES
('super_admin','مدير النظام','Super administrator'),
('admin','مدير','Administrator'),
('booking_employee','موظف حجوزات','Booking employee'),
('fleet_employee','موظف أسطول','Fleet employee'),
('accountant','محاسب','Accountant'),
('customer','عميل','Customer')
ON DUPLICATE KEY UPDATE name_ar=VALUES(name_ar),name_en=VALUES(name_en);

INSERT INTO permissions(name,module,description) VALUES
('dashboard.view','dashboard','عرض لوحة التحكم'),
('cars.view','cars','عرض السيارات'),('cars.create','cars','إضافة السيارات'),('cars.update','cars','تعديل السيارات'),('cars.delete','cars','حذف السيارات'),
('bookings.view','bookings','عرض الحجوزات'),('bookings.approve','bookings','اعتماد الحجوزات'),('bookings.update','bookings','تحديث الحجوزات'),
('customers.view','customers','عرض العملاء'),('customers.verify','customers','مراجعة وثائق العملاء'),
('payments.view','payments','عرض المدفوعات'),('payments.manage','payments','إدارة المدفوعات'),
('maintenance.manage','maintenance','إدارة الصيانة'),('reports.view','reports','عرض التقارير'),('settings.manage','settings','إدارة الإعدادات')
ON DUPLICATE KEY UPDATE module=VALUES(module),description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.name='super_admin';
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.name IN ('dashboard.view','cars.view','bookings.view','bookings.approve','bookings.update','customers.view','customers.verify','payments.view','reports.view') WHERE r.name='admin';
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.name IN ('dashboard.view','cars.view','bookings.view','bookings.approve','bookings.update','customers.view') WHERE r.name='booking_employee';
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.name IN ('dashboard.view','cars.view','cars.create','cars.update','maintenance.manage','bookings.view','bookings.update') WHERE r.name='fleet_employee';
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.name IN ('dashboard.view','bookings.view','payments.view','payments.manage','reports.view') WHERE r.name='accountant';

INSERT INTO settings(setting_key,setting_value,value_type,is_public) VALUES
('company_name_ar','مساركم','string',1),('company_name_en','MASARCOM','string',1),
('default_currency','USD','string',1),('tax_rate','0','number',1),('late_fee_per_day','0','number',0),
('cancellation_hours','24','number',1),('minimum_driver_age','21','number',1),
('booking_auto_confirm','0','boolean',0),('maintenance_mode','0','boolean',0)
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),value_type=VALUES(value_type),is_public=VALUES(is_public);

INSERT INTO payment_methods(name_ar,name_en,code,instructions_ar,instructions_en,status) VALUES
('تحويل بنكي','Bank transfer','bank_transfer','أدخل رقم الحوالة وأرفق الإيصال.','Enter the transfer number and attach the receipt.',1),
('نقداً','Cash','cash','يتم الدفع في الفرع.','Pay at the branch.',1)
ON DUPLICATE KEY UPDATE name_ar=VALUES(name_ar),name_en=VALUES(name_en),instructions_ar=VALUES(instructions_ar),instructions_en=VALUES(instructions_en),status=VALUES(status);
