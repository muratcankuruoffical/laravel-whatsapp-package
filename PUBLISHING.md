# Paketi Yayınlama Rehberi

Bu rehber, Laravel WhatsApp Web.js paketinizi Packagist'e yayınlama adımlarını açıklar.

## 📋 Yayınlama Öncesi Kontrol Listesi

### 1. Paket Bilgilerini Güncelleyin

`composer.json` dosyasında:
```json
{
    "name": "kullaniciadi/laravel-whatsapp-webjs",
    "description": "Laravel package for WhatsApp Web.js integration",
    "authors": [
        {
            "name": "Your Name",
            "email": "your.email@example.com"
        }
    ]
}
```

### 2. Namespace'leri Güncelleyin

Tüm dosyalarda `YourName\LaravelWhatsappWebjs` namespace'ini kendi namespace'iniz ile değiştirin:

```bash
# Toplu değiştirme (macOS/Linux)
find . -type f -name "*.php" -exec sed -i 's/YourName\\LaravelWhatsappWebjs/KullaniciAdi\\LaravelWhatsappWebjs/g' {} +

# Windows için PowerShell
Get-ChildItem -Recurse -Include "*.php" | ForEach-Object {
    (Get-Content $_.FullName) -replace 'YourName\\LaravelWhatsappWebjs', 'KullaniciAdi\\LaravelWhatsappWebjs' | Set-Content $_.FullName
}
```

### 3. README'yi Kişiselleştirin

- Paket adını güncelleyin
- Kendi bilgilerinizi ekleyin
- Packagist badge'lerini düzenleyin

## 🚀 GitHub'a Yükleme

### 1. Git Repository Oluşturun

```bash
cd laravel-whatsapp-package
git init
git add .
git commit -m "Initial commit: Laravel WhatsApp Web.js package"
```

### 2. GitHub'da Repository Oluşturun

1. GitHub'da yeni repository oluşturun
2. Repository adı: `laravel-whatsapp-webjs`
3. Public olarak ayarlayın

### 3. Remote Ekleyin ve Push Yapın

```bash
git remote add origin https://github.com/kullaniciadi/laravel-whatsapp-webjs.git
git branch -M main
git push -u origin main
```

## 📦 Packagist'e Yayınlama

### 1. Packagist Hesabı

1. [Packagist.org](https://packagist.org) adresinde hesap oluşturun
2. GitHub hesabınızla bağlayın

### 2. Paketi Submit Edin

1. Packagist'te "Submit" butonuna tıklayın
2. GitHub repository URL'nizi girin:
   ```
   https://github.com/kullaniciadi/laravel-whatsapp-webjs
   ```
3. "Check" butonuna tıklayın
4. Doğrulama başarılı olursa "Submit" yapın

### 3. Auto-Update Ayarlayın

GitHub repository'nizde webhook ayarlayın:

1. Repository Settings > Webhooks
2. "Add webhook" tıklayın
3. Payload URL: `https://packagist.org/api/github?username=kullaniciadi`
4. Content type: `application/json`
5. Secret: Packagist profilinizden alın
6. Events: "Just the push event"

## 🏷️ Versiyonlama

### Semantic Versioning

```bash
# İlk release
git tag v1.0.0
git push origin v1.0.0

# Patch release (bug fix)
git tag v1.0.1
git push origin v1.0.1

# Minor release (new features)
git tag v1.1.0
git push origin v1.1.0

# Major release (breaking changes)
git tag v2.0.0
git push origin v2.0.0
```

### Release Notes

Her tag için GitHub'da release notes oluşturun:

1. GitHub repository > Releases
2. "Create a new release"
3. Tag'i seçin
4. Release notes yazın
5. "Publish release"

## 📊 Paket Kullanımı

Yayınlandıktan sonra kullanıcılar şu şekilde yükleyebilir:

```bash
composer require kullaniciadi/laravel-whatsapp-webjs
```

## 🔄 Güncelleme Süreci

### 1. Değişiklikleri Yapın

```bash
# Kod değişiklikleri
git add .
git commit -m "feat: add new feature"
git push origin main
```

### 2. CHANGELOG Güncelleyin

`CHANGELOG.md` dosyasını güncelleyin:

```markdown
## [1.1.0] - 2024-01-15

### Added
- New feature X
- Improved Y functionality

### Fixed
- Bug Z fix

### Changed
- Updated dependency versions
```

### 3. Yeni Version Tag'i

```bash
git tag v1.1.0
git push origin v1.1.0
```

Packagist otomatik olarak güncellenecektir.

## 📈 Paket Popülerliğini Artırma

### 1. Dokümantasyon

- Detaylı README
- Code examples
- Video tutorials
- Blog yazıları

### 2. Community

- Laravel community'de paylaşım
- Reddit r/laravel
- Twitter/X paylaşımları
- Laravel News'e submit

### 3. Kalite

- Comprehensive tests
- CI/CD pipeline
- Code quality tools (PHPStan, PHP CS Fixer)
- Security audits

## 🛡️ Güvenlik

### 1. Security Policy

`SECURITY.md` dosyası oluşturun:

```markdown
# Security Policy

## Reporting a Vulnerability

Please report security vulnerabilities to: security@example.com

We will respond within 48 hours.
```

### 2. Dependency Updates

```bash
# Güvenlik güncellemelerini kontrol edin
composer audit

# Bağımlılıkları güncelleyin
composer update
```

## 📋 Maintenance Checklist

### Haftalık
- [ ] Issue'ları kontrol et
- [ ] Pull request'leri review et
- [ ] Security updates kontrol et

### Aylık
- [ ] Dependencies güncelle
- [ ] Performance metrics kontrol et
- [ ] Documentation güncelle

### Yıllık
- [ ] Major version planning
- [ ] Roadmap güncelle
- [ ] Breaking changes evaluate et

## 🎯 Success Metrics

- Download sayısı
- GitHub stars
- Issue resolution time
- Community contributions
- Documentation quality

## 📞 Support

Paket kullanıcıları için destek kanalları:

1. GitHub Issues (bugs, feature requests)
2. Discussions (questions, help)
3. Email support (premium users)
4. Discord/Slack community

Bu adımları takip ederek paketinizi başarıyla yayınlayabilir ve maintain edebilirsiniz!
