# TagMe3ty - Hardware Store E-commerce Platform with Live Chat Support

A comprehensive e-commerce platform specifically designed for hardware stores, built with Laravel 11. Features real-time customer support chat, hardware product management, inventory tracking, and role-based access control for seamless hardware retail operations.

## � Features

### Hardware Store E-commerce
- **Hardware Product Catalog**: Complete management of tools, equipment, building materials, and hardware supplies
- **Category Management**: Organized product categories (Tools, Electrical, Plumbing, Building Materials, Safety Equipment, etc.)
- **Inventory Tracking**: Real-time stock management with low-stock alerts
- **Product Specifications**: Detailed technical specifications, dimensions, and compatibility information
- **Bulk Pricing**: Support for wholesale and retail pricing tiers
- **Product Search**: Advanced search with filters for brand, category, price range, and specifications

### Live Customer Support Chat
- **Real-time Technical Support**: Instant communication between customers and hardware experts
- **Product Consultation**: Get expert advice on tool selection and project requirements
- **Installation Guidance**: Chat support for installation questions and troubleshooting
- **Order Assistance**: Help with bulk orders and custom requirements
- **Auto-assignment**: Automatic assignment to specialized sales representatives
- **File Sharing**: Share product images, installation diagrams, and technical documents

### Hardware Store Management
- **Inventory Dashboard**: Monitor stock levels, track popular items, and manage suppliers
- **Sales Analytics**: Track sales by category, seasonal trends, and customer preferences
- **Staff Management**: Role-based access for store managers, sales staff, and technical experts
- **Customer Profiles**: Track customer purchase history and project requirements
- **Supplier Integration**: Manage supplier information and purchase orders

## 🛠 Tech Stack

- **Backend**: Laravel 11 (PHP 8.2+)
- **Database**: MySQL 8.0+
- **Authentication**: JWT (tymon/jwt-auth)
- **Caching**: Redis (for inventory and product data)
- **Queue System**: Laravel Queues (for order processing)
- **Development**: Laravel Sail (Docker)

## 📋 Requirements

- PHP 8.2 or higher
- Composer
- MySQL 8.0+ or MariaDB 10.3+
- Node.js 18+ (for asset compilation)
- Redis (recommended for inventory caching)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/Hossamesmail2003/Tagme3ty.git
cd Tagme3ty
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Environment Setup
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure Database
Edit `.env` file with your database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tagme3ty_hardware
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 5. JWT Configuration
```bash
php artisan jwt:secret
```

### 6. Run Migrations and Seeders
```bash
php artisan migrate:fresh --seed
```

### 7. Start Development Server
```bash
php artisan serve
```

## 🐳 Docker Development (Laravel Sail)

### Quick Start with Sail
```bash
# Install Sail
composer require laravel/sail --dev

# Publish Sail configuration
php artisan sail:install

# Start containers
./vendor/bin/sail up -d

# Run migrations with hardware store sample data
./vendor/bin/sail artisan migrate:fresh --seed
```

### Sail Commands
```bash
# Start services
./vendor/bin/sail up -d

# Stop services
./vendor/bin/sail down

# Run Artisan commands
./vendor/bin/sail artisan migrate

# Access container shell
./vendor/bin/sail shell
```

## 📚 API Documentation

### Authentication Endpoints

#### Register Customer/Staff
```http
POST /api/auth/register
Content-Type: application/json

{
    "name": "John Smith",
    "email": "john@hardwarestore.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "customer"
}
```

#### Login
```http
POST /api/auth/login
Content-Type: application/json

{
    "email": "john@hardwarestore.com",
    "password": "password123"
}
```

#### Get User Profile
```http
GET /api/auth/me
Authorization: Bearer {token}
```

### Hardware Product Endpoints

#### Get Hardware Products
```http
GET /api/products?page=1&per_page=15&category=tools&brand=dewalt&min_price=50&max_price=500
```

#### Get Product Details with Specifications
```http
GET /api/products/{id}
```

#### Search Products
```http
GET /api/products/search?q=drill&category=power-tools&in_stock=true
```

### Customer Support Chat Endpoints

#### Start Technical Support Conversation
```http
POST /api/conversations
Authorization: Bearer {token}
Content-Type: application/json

{
    "message": "I need help choosing the right drill for concrete work",
    "subject": "Tool Selection - Concrete Drilling",
    "priority": "normal",
    "category": "technical_support"
}
```

#### Send Message with File Attachment
```http
POST /api/conversations/{id}/messages
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
    "message": "Here's a photo of the installation area",
    "type": "image",
    "file": [uploaded_file]
}
```

#### Get Support Conversations
```http
GET /api/conversations
Authorization: Bearer {token}
```

### Inventory Management Endpoints

#### Check Stock Levels
```http
GET /api/inventory/stock-levels
Authorization: Bearer {staff_token}
```

#### Update Inventory
```http
PUT /api/inventory/{product_id}
Authorization: Bearer {staff_token}
Content-Type: application/json

{
    "quantity": 50,
    "low_stock_threshold": 10,
    "supplier_id": 1
}
```

### Admin/Manager Endpoints

#### Get Store Analytics
```http
GET /api/admin/analytics
Authorization: Bearer {admin_token}
```

#### Manage Staff
```http
GET /api/admin/staff
POST /api/admin/staff
PUT /api/admin/staff/{id}
DELETE /api/admin/staff/{id}
Authorization: Bearer {admin_token}
```

#### Inventory Reports
```http
GET /api/admin/inventory-report?period=monthly&category=tools
Authorization: Bearer {admin_token}
```

## 🔧 Configuration

### Hardware Store Configuration
Create `config/hardware_store.php`:
```php
return [
    'categories' => [
        'hand_tools' => 'Hand Tools',
        'power_tools' => 'Power Tools',
        'electrical' => 'Electrical Supplies',
        'plumbing' => 'Plumbing Supplies',
        'building_materials' => 'Building Materials',
        'safety_equipment' => 'Safety Equipment',
        'hardware' => 'Hardware & Fasteners',
        'paint_supplies' => 'Paint & Supplies',
    ],
    'inventory' => [
        'low_stock_threshold' => 10,
        'auto_reorder' => true,
        'track_serial_numbers' => true,
    ],
    'chat_support' => [
        'max_message_length' => 2000,
        'file_uploads' => [
            'enabled' => true,
            'max_size' => 5120, // 5MB for technical diagrams
            'allowed_types' => ['jpg', 'jpeg', 'png', 'pdf', 'dwg'],
        ],
        'auto_assignment' => [
            'enabled' => true,
            'strategy' => 'expertise_based', // Match customers with specialized staff
        ],
    ],
];
```

### Queue Configuration for Order Processing
```env
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## 🗄 Database Schema

### Key Tables

#### Users (Customers, Staff, Managers)
- `id`, `name`, `email`, `role`, `specialization`, `is_active`, `last_assigned_at`
- Roles: `admin`, `manager`, `sales_staff`, `technical_expert`, `customer`
- Specializations: `tools`, `electrical`, `plumbing`, `building_materials`

#### Products (Hardware Items)
- `id`, `category_id`, `name`, `sku`, `brand`, `model`, `description`, `specifications`
- `price`, `wholesale_price`, `quantity`, `low_stock_threshold`, `weight`, `dimensions`

#### Categories (Hardware Categories)
- `id`, `name`, `slug`, `description`, `parent_id` (for subcategories)

#### Conversations (Customer Support)
- `id`, `customer_id`, `staff_id`, `subject`, `category`, `status`, `priority`
- Categories: `technical_support`, `product_inquiry`, `order_assistance`, `installation_help`

#### Messages (Support Chat)
- `id`, `conversation_id`, `sender_id`, `content`, `type`, `file_path`, `read_at`

#### Inventory_Logs
- `id`, `product_id`, `action`, `quantity_change`, `reason`, `staff_id`, `created_at`

## 👥 User Roles & Permissions

### Customer
- Browse hardware catalog with detailed specifications
- Get technical support and product recommendations
- Track order history and project requirements
- Access installation guides and product manuals

### Sales Staff
- Assist customers with product selection
- Process orders and handle customer inquiries
- Access basic inventory information
- Provide general product support

### Technical Expert
- Provide specialized technical support
- Assist with complex installation questions
- Recommend professional-grade tools and equipment
- Handle technical product specifications

### Store Manager
- Full inventory management
- Staff scheduling and assignment
- Sales analytics and reporting
- Customer relationship management

### Administrator
- Complete system access
- User and role management
- System configuration
- Advanced analytics and reporting

## 🧪 Testing

### Run Tests
```bash
php artisan test
```

### Test Hardware Store Features
```bash
php artisan test --testsuite=Feature --filter=HardwareStore
php artisan test --testsuite=Feature --filter=Inventory
php artisan test --testsuite=Feature --filter=CustomerSupport
```

## 🚀 Deployment

### Production Setup for Hardware Store

1. **Environment Configuration**
```bash
cp .env.example .env.production
# Configure production database and Redis
```

2. **Optimize for Hardware Catalog**
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
composer install --optimize-autoloader --no-dev
```

3. **Database Migration with Hardware Data**
```bash
php artisan migrate --force
php artisan db:seed --class=HardwareStoreSeeder
```

4. **Queue Workers for Order Processing**
```bash
php artisan queue:work --daemon --queue=orders,inventory,notifications
```

### Server Requirements
- PHP 8.2+ with extensions: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML, GD (for product images)
- Web server (Nginx/Apache) with file upload support
- MySQL 8.0+ or MariaDB 10.3+
- Redis (essential for inventory caching)
- SSL certificate (for secure transactions)

## 🔒 Security Features

- JWT token authentication for secure API access
- Role-based access control for different staff levels
- Secure file upload for technical documents
- Input validation for product specifications
- Rate limiting on API endpoints
- Encrypted customer data storage
- Audit trails for inventory changes

## 📈 Performance Optimization

- Redis caching for product catalog and inventory
- Database indexing for product search and filtering
- Image optimization for product photos
- CDN integration for static assets
- Optimized queries for large product catalogs
- Background processing for inventory updates

## 🤝 Contributing

1. Fork the repository at [https://github.com/Hossamesmail2003/Tagme3ty](https://github.com/Hossamesmail2003/Tagme3ty)
2. Create a feature branch (`git checkout -b feature/hardware-feature`)
3. Commit your changes (`git commit -m 'Add hardware store feature'`)
4. Push to the branch (`git push origin feature/hardware-feature`)
5. Open a Pull Request

### Development Guidelines
- Follow PSR-12 coding standards
- Write tests for new hardware store features
- Update API documentation for new endpoints
- Use meaningful commit messages
- Test with realistic hardware store data

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:
- Create an issue on [GitHub](https://github.com/Hossamesmail2003/Tagme3ty/issues)
- Email: support@tagme3ty.com
- Documentation: [Wiki](https://github.com/Hossamesmail2003/Tagme3ty/wiki)

## 🙏 Acknowledgments

- Laravel Framework
- JWT Auth Package (tymon/jwt-auth)
- Laravel Sail for development environment
- Hardware store industry best practices
- All contributors and beta testers

---

**TagMe3ty** - Empowering hardware stores with modern e-commerce and expert customer support.

*Built for hardware professionals, by developers who understand retail.*


