# SpeakUp Unified Design System

## 🎨 Modern Design Language - SproutBook & SwapSquare Inspired

**Framework**: ............
**Principles**: 8pt spacing system, soft shadows, large radius corners
**Aesthetic**: Clean, modern SaaS design with vibrant green primary and colorful accents

---

## 🌈 Color Palette

### **SpeakUp Color System (Based on SproutBook/SwapSquare Specification)**
```css
:root {
  /* Core Brand Colors - SproutBook Inspired (Fresh Garden Theme) */
  --background: 0 0% 100%;
  --foreground: 210 30% 12%;
  --muted: 210 20% 96%;
  --muted-foreground: 215 16% 47%;
  --popover: 0 0% 100%;
  --popover-foreground: 210 40% 8%;
  --card: 0 0% 100%;
  --card-foreground: 210 40% 8%;
  --border: 214 32% 91%;
  --input: 214 32% 91%;
  --primary: 158 77% 40%;        /* #15B67F - Fresh Garden Green */
  --primary-foreground: 0 0% 100%;
  --secondary: 158 40% 96%;      /* #F0FDF4 - Light Green */
  --secondary-foreground: 158 77% 20%;
  --accent: 147 62% 47%;         /* #22C55E - Vibrant Accent */
  --accent-foreground: 0 0% 100%;
  --destructive: 0 72% 51%;      /* #EF4444 - Error Red */
  --destructive-foreground: 0 0% 100%;
  --ring: 147 64% 57%;           /* #34D399 - Focus Ring */
  --radius: 14px;                /* Large radius corners (lg) */

  /* Chart Colors for Analytics */
  --chart-green: 147 62% 47%;    /* #22C55E */
  --chart-blue: 200 98% 45%;     /* #0EA5E9 */
  --chart-orange: 32 95% 51%;    /* #F59E0B */
  --chart-purple: 258 82% 72%;   /* #A78BFA */
  --chart-red: 0 72% 51%;        /* #EF4444 */
}

.dark {
  --background: 210 10% 10%;
  --foreground: 0 0% 98%;
  --muted: 210 10% 15%;
  --muted-foreground: 215 16% 60%;
  --popover: 210 10% 10%;
  --popover-foreground: 0 0% 98%;
  --card: 210 10% 10%;
  --card-foreground: 0 0% 98%;
  --border: 215 16% 20%;
  --input: 215 16% 20%;
  --primary: 158 77% 40%;
  --primary-foreground: 0 0% 100%;
  --secondary: 215 16% 15%;
  --secondary-foreground: 0 0% 98%;
  --accent: 147 62% 47%;
  --accent-foreground: 0 0% 100%;
  --destructive: 0 72% 51%;
  --destructive-foreground: 0 0% 100%;
  --ring: 147 64% 57%;
}
```

### **Portal-Specific Themes (Based on Sample Design)**
```css
/* Customer Portal - Fresh and Welcoming (SproutBook Style) */
.customer-portal {
  --primary: 158 77% 40%;         /* #15B67F - Fresh green */
  --accent: 147 62% 47%;          /* #22C55E - Vibrant green */
  --chart-primary: 147 62% 47%;   /* Green charts */
  --portal-mood: "fresh-garden";
}

/* Admin Portal - Professional and Powerful (SwapSquare Style) */
.admin-portal {
  --primary: 147 65% 35%;         /* #16A34A - Deeper green */
  --accent: 158 73% 45%;          /* #10B981 - Professional green */
  --chart-primary: 158 73% 45%;   /* Professional charts */
  --portal-mood: "professional-market";
}

/* Provider Portal - Efficient and Business-Focused */
.provider-portal {
  --primary: 158 77% 40%;         /* #15B67F - Consistent green */
  --accent: 174 72% 56%;          /* #14B8A6 - Teal variation */
  --chart-primary: 174 72% 56%;   /* Teal charts */
  --portal-mood: "business-efficient";
}
```

---

## 🔤 Typography System

### **Font Families**
```css
:root {
  --font-primary: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
  --font-mono: "JetBrains Mono", "Fira Code", Consolas, monospace;
}
```

### **Font Scale (1.125 - Major Second)**
```css
:root {
  --text-xs: 0.75rem;    /* 12px */
  --text-sm: 0.875rem;   /* 14px */
  --text-base: 1rem;     /* 16px */
  --text-lg: 1.125rem;   /* 18px */
  --text-xl: 1.25rem;    /* 20px */
  --text-2xl: 1.5rem;    /* 24px */
  --text-3xl: 1.875rem;  /* 30px */
  --text-4xl: 2.25rem;   /* 36px */
  --text-5xl: 3rem;      /* 48px */
  --text-6xl: 3.75rem;   /* 60px */
}
```

### **Font Weights**
```css
:root {
  --weight-light: 300;
  --weight-normal: 400;
  --weight-medium: 500;
  --weight-semibold: 600;
  --weight-bold: 700;
  --weight-extrabold: 800;
}
```

### **Line Heights**
```css
:root {
  --leading-tight: 1.25;
  --leading-snug: 1.375;
  --leading-normal: 1.5;
  --leading-relaxed: 1.625;
  --leading-loose: 2;
}
```

---

## 📐 Spacing & Layout

### **Spacing Scale**
```css
:root {
  --space-xs: 0.25rem;   /* 4px */
  --space-sm: 0.5rem;    /* 8px */
  --space-base: 1rem;    /* 16px */
  --space-lg: 1.5rem;    /* 24px */
  --space-xl: 2rem;      /* 32px */
  --space-2xl: 3rem;     /* 48px */
  --space-3xl: 4rem;     /* 64px */
}
```

### **Border Radius (Following Sample Specification)**
```css
:root {
  --radius-sm: 0.375rem;   /* 6px */
  --radius-base: 0.5rem;   /* 8px */
  --radius-md: 0.75rem;    /* 12px */
  --radius-lg: 0.875rem;   /* 14px - Primary radius */
  --radius-xl: 1.25rem;    /* 20px - Large cards */
  --radius-2xl: 1.75rem;   /* 28px - Hero sections */
  --radius-full: 9999px;   /* Full round */
}
```

---

## 🎭 Component Tokens

### **Component Specifications (Based on Samples)**

#### **Button Styles (shadcn/ui + Sample Aesthetic)**
```css
/* Primary Button - Fresh Green */
.btn-primary {
  background: hsl(var(--primary));
  color: hsl(var(--primary-foreground));
  border-radius: var(--radius-lg);     /* 14px */
  height: 2.75rem;                     /* h-11 - 44px */
  padding: 0 1.5rem;                   /* px-6 */
  font-weight: 500;                    /* medium */
  gap: 0.5rem;                         /* gap-2 for icons */
  box-shadow: 0 10px 24px rgba(0,0,0,.08);  /* soft shadow */
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-primary:hover {
  background: hsl(var(--primary));
  opacity: 0.9;
  transform: translateY(-1px);
  box-shadow: 0 15px 30px rgba(0,0,0,.12);
}

/* Secondary Button */
.btn-secondary {
  background: hsl(var(--secondary));
  color: hsl(var(--secondary-foreground));
  border-radius: var(--radius-lg);
  height: 2.75rem;
  padding: 0 1.5rem;
  font-weight: 500;
  gap: 0.5rem;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

/* Outline Button */
.btn-outline {
  background: transparent;
  color: hsl(var(--primary));
  border: 1px solid hsl(var(--border));
  border-radius: var(--radius-lg);
  height: 2.75rem;
  padding: 0 1.5rem;
  font-weight: 500;
  gap: 0.5rem;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-outline:hover {
  background: hsl(var(--accent));
  color: hsl(var(--accent-foreground));
}
```

#### **Card Styles (Following Sample Design)**
```css
/* Default Card - Large Radius & Soft Shadow */
.card {
  background: hsl(var(--card));
  color: hsl(var(--card-foreground));
  border-radius: var(--radius-2xl);    /* 28px - Large corners */
  border: 1px solid hsl(var(--border));
  box-shadow: 0 10px 24px rgba(0,0,0,.08);  /* soft shadow */
  padding: 1.5rem;                     /* p-6 */
}

/* Metric Cards (Like Dashboard Stats) */
.metric-card {
  background: hsl(var(--card));
  border-radius: var(--radius-2xl);
  padding: 1.5rem;
  box-shadow: 0 10px 24px rgba(0,0,0,.08);
  transition: all 0.2s ease;
}

.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 20px 40px rgba(0,0,0,.12);
}

/* Colorful Metric Cards (Like Sample Dashboard) */
.metric-card-green {
  background: linear-gradient(135deg, #22C55E, #16A34A);
  color: white;
  border-radius: var(--radius-2xl);
  padding: 1.5rem;
}

.metric-card-blue {
  background: linear-gradient(135deg, #3B82F6, #1D4ED8);
  color: white;
  border-radius: var(--radius-2xl);
  padding: 1.5rem;
}

.metric-card-orange {
  background: linear-gradient(135deg, #F59E0B, #D97706);
  color: white;
  border-radius: var(--radius-2xl);
  padding: 1.5rem;
}

.metric-card-purple {
  background: linear-gradient(135deg, #A855F7, #7C3AED);
  color: white;
  border-radius: var(--radius-2xl);
  padding: 1.5rem;
}
```

#### **Form Elements (Clean & Modern)**
```css
/* Input Fields */
.input {
  background: hsl(var(--background));
  border: 1px solid hsl(var(--border));
  border-radius: var(--radius-lg);     /* 14px */
  height: 2.75rem;                     /* h-11 */
  padding: 0 1rem;
  font-size: 0.875rem;                 /* text-sm */
  transition: all 0.2s ease;
}

.input:focus {
  outline: none;
  border-color: hsl(var(--ring));
  box-shadow: 0 0 0 2px hsl(var(--ring) / 0.2);
}

.input::placeholder {
  color: hsl(var(--muted-foreground));
}
```

#### **Navigation & Sidebar (Following Sample Layout)**
```css
/* Sidebar Navigation */
.sidebar {
  background: hsl(var(--card));
  border-right: 1px solid hsl(var(--border));
  width: 16rem;                        /* w-64 */
  height: 100vh;
  padding: 1.5rem 1rem;
}

/* Navigation Items */
.nav-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;                        /* gap-3 */
  padding: 0.75rem 1rem;
  border-radius: var(--radius-lg);
  font-weight: 500;
  color: hsl(var(--muted-foreground));
  transition: all 0.2s ease;
}

.nav-item:hover {
  background: hsl(var(--muted));
  color: hsl(var(--foreground));
}

.nav-item.active {
  background: hsl(var(--primary));
  color: hsl(var(--primary-foreground));
}
```

#### **Badges & Status Indicators**
```css
/* Status Badges */
.badge {
  display: inline-flex;
  align-items: center;
  border-radius: var(--radius-base);   /* 8px */
  padding: 0.25rem 0.75rem;            /* px-3 py-1 */
  font-size: 0.75rem;                  /* text-xs */
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.025em;
}

.badge-success {
  background: hsl(var(--secondary));
  color: hsl(var(--primary));
}

.badge-warning {
  background: hsl(var(--chart-orange) / 0.1);
  color: hsl(var(--chart-orange));
}

.badge-error {
  background: hsl(var(--destructive) / 0.1);
  color: hsl(var(--destructive));
}
```

### **Card Styles**
```css
/* Default Card */
.card {
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-xl);
  padding: 1.5rem;
  box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.08);
}

/* Interactive Card */
.card-interactive {
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-xl);
  padding: 1.5rem;
  transition: all 0.2s ease;
  cursor: pointer;
}

.card-interactive:hover {
  border-color: var(--primary);
  box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.1);
  transform: scale(1.02);
}
```

### **Form Elements**
```css
/* Input Field */
.input {
  background: var(--white);
  border: 1px solid var(--gray-300);
  border-radius: var(--radius-lg);
  padding: 0.75rem 1rem;
  font-size: var(--text-base);
  transition: all 0.2s ease;
}

.input:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
}

.input.error {
  border-color: var(--error);
  box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
}

.input.success {
  border-color: var(--success);
  box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
}
```

---

## 🌟 Elevation & Shadows

### **Shadow System**
```css
:root {
  --shadow-sm: 0 1px 2px 0 rgba(15, 23, 42, 0.05);
  --shadow-base: 0 1px 3px 0 rgba(15, 23, 42, 0.1), 0 1px 2px 0 rgba(15, 23, 42, 0.06);
  --shadow-md: 0 4px 6px -1px rgba(15, 23, 42, 0.1), 0 2px 4px -1px rgba(15, 23, 42, 0.06);
  --shadow-lg: 0 10px 15px -3px rgba(15, 23, 42, 0.1), 0 4px 6px -2px rgba(15, 23, 42, 0.05);
  --shadow-xl: 0 20px 25px -5px rgba(15, 23, 42, 0.1), 0 10px 10px -5px rgba(15, 23, 42, 0.04);
  --shadow-2xl: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
}
```

---

## 🎯 Portal-Specific Customizations

### **Customer Portal Theme**
```css
.customer-portal {
  /* Bright, welcoming, consumer-focused */
  --portal-primary: var(--primary);
  --portal-bg: var(--white);
  --portal-surface: var(--white);
  --portal-accent: var(--primary-light);
}
```

### **Admin Portal Theme**
```css
.admin-portal {
  /* Professional, powerful, data-focused */
  --portal-primary: var(--primary-hover);
  --portal-bg: var(--gray-50);
  --portal-surface: var(--white);
  --portal-sidebar: var(--gray-800);
  --portal-text: var(--gray-900);
}
```

### **Provider Portal Theme**
```css
.provider-portal {
  /* Efficient, business-focused, operational */
  --portal-primary: #14B8A6;
  --portal-bg: var(--gray-50);
  --portal-surface: var(--white);
  --portal-sidebar: var(--gray-900);
  --portal-accent: #14B8A6;
}
```

---

## 📱 Responsive Design

### **Breakpoints**
```css
:root {
  --breakpoint-xs: 475px;
  --breakpoint-sm: 640px;
  --breakpoint-md: 768px;
  --breakpoint-lg: 1024px;
  --breakpoint-xl: 1280px;
  --breakpoint-2xl: 1536px;
}
```

### **Container Sizes**
```css
.container {
  width: 100%;
  margin-left: auto;
  margin-right: auto;
  padding-left: 1rem;
  padding-right: 1rem;
}

@media (min-width: 640px) {
  .container { max-width: 640px; }
}

@media (min-width: 768px) {
  .container { max-width: 768px; }
}

@media (min-width: 1024px) {
  .container { max-width: 1024px; }
}

@media (min-width: 1280px) {
  .container { max-width: 1280px; }
}
```

---

## 🔧 Implementation in Tailwind CSS

### **Tailwind Config Extension**
```javascript
// tailwind.config.js
module.exports = {
  theme: {
    extend: {
      colors: {
        primary: {
          DEFAULT: '#6366F1',
          hover: '#4F46E5',
          light: '#EEF2FF',
        },
        gray: {
          50: '#F8FAFC',
          100: '#F1F5F9',
          200: '#E2E8F0',
          300: '#CBD5E1',
          400: '#94A3B8',
          500: '#64748B',
          600: '#475569',
          700: '#334155',
          800: '#1E293B',
          900: '#0F172A',
        }
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
        mono: ['JetBrains Mono', 'Consolas', 'monospace'],
      },
      boxShadow: {
        'primary': '0 10px 15px -3px rgba(99, 102, 241, 0.2)',
        'primary-lg': '0 20px 25px -5px rgba(99, 102, 241, 0.3)',
      }
    }
  }
}
```

This unified design system ensures consistency across all three portals while allowing for subtle portal-specific customizations that enhance the user experience for different user types (customers, admins, providers).

---

## 📧 Email Template Design Guidelines

### **Email Design System**
All email templates follow the SpeakUp design system with professional, branded layouts optimized for email clients.

### **Color Palette for Emails**
```css
/* Primary Brand Colors */
--email-primary: #15B67F;        /* Fresh Garden Green */
--email-secondary: #F0FDF4;      /* Light Green Background */
--email-accent: #22C55E;         /* Vibrant Accent */
--email-text: #1F2937;           /* Dark Gray Text */
--email-muted: #6B7280;          /* Muted Text */
--email-border: #E5E7EB;         /* Light Border */
--email-background: #FFFFFF;     /* White Background */
```

### **Typography Standards**
- **Headings**: 24px-32px, bold, #1F2937
- **Body Text**: 16px, regular, #1F2937
- **Small Text**: 14px, regular, #6B7280
- **Password Display**: 16px, monospace, #15B67F, highlighted background
- **Button Text**: 16px, bold, white on #15B67F

### **Layout Structure**
```html
<!-- Email Container -->
<div style="max-width: 600px; margin: 0 auto; background: #FFFFFF;">
  <!-- Header -->
  <div style="padding: 32px; background: #F0FDF4; border-radius: 14px 14px 0 0;">
    <h1 style="color: #15B67F; font-size: 28px; margin: 0;">SpeakUp</h1>
  </div>
  
  <!-- Content -->
  <div style="padding: 32px;">
    <!-- Main content with 8pt spacing system -->
  </div>
  
  <!-- Footer -->
  <div style="padding: 24px; background: #F9FAFB; border-radius: 0 0 14px 14px;">
    <!-- Footer content -->
  </div>
</div>
```

### **Component Standards**

#### **Buttons**
```html
<a href="#" style="
  display: inline-block;
  padding: 12px 24px;
  background: #15B67F;
  color: white;
  text-decoration: none;
  border-radius: 14px;
  font-weight: bold;
  font-size: 16px;
">Call to Action</a>
```

#### **Password Display**
```html
<div style="
  background: #F0FDF4;
  border: 2px solid #15B67F;
  border-radius: 14px;
  padding: 16px;
  margin: 16px 0;
  text-align: center;
">
  <div style="font-family: monospace; font-size: 18px; color: #15B67F; font-weight: bold;">
    TempPass123!
  </div>
  <div style="font-size: 14px; color: #6B7280; margin-top: 8px;">
    Temporary Password
  </div>
</div>
```

#### **Cards**
```html
<div style="
  background: #FFFFFF;
  border: 1px solid #E5E7EB;
  border-radius: 14px;
  padding: 24px;
  margin: 16px 0;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
">
  <!-- Card content -->
</div>
```

### **Email Template Types**

#### **Provider Welcome Email**
- **Subject**: "Welcome to SpeakUp Provider Network!"
- **Template**: `provider-application-approved.html`
- **Features**: Password display, onboarding guide, login instructions
- **CTA Buttons**: "Access Provider Portal", "View Onboarding Guide"

#### **Provider Application Confirmation**
- **Subject**: "Application Received - SpeakUp"
- **Template**: `provider-application-submitted.html`
- **Features**: Application number, next steps, contact information

#### **Provider Application Rejection**
- **Subject**: "Provider Application Update - SpeakUp"
- **Template**: `provider-application-rejected.html`
- **Features**: Rejection reason, reapplication options, support contact

#### **Admin Alert Email**
- **Subject**: "New Provider Application - SpeakUp"
- **Template**: `admin-new-application-alert.html`
- **Features**: Provider details, application summary, review link

#### **Customer Welcome Email**
- **Subject**: "Welcome to SpeakUp!"
- **Template**: `welcome.html`
- **Features**: Onboarding guide, account details, special offers

### **Responsive Design**
- **Mobile-First**: Optimized for mobile email clients
- **Breakpoints**: 600px max-width for desktop, fluid for mobile
- **Touch Targets**: Minimum 44px for buttons and links
- **Readable Text**: Minimum 16px font size for body text

### **Accessibility Standards**
- **Color Contrast**: WCAG AA compliant (4.5:1 ratio)
- **Alt Text**: All images include descriptive alt text
- **Semantic HTML**: Proper heading hierarchy and structure
- **Screen Reader**: Compatible with assistive technologies

### **Email Client Compatibility**
- **Gmail**: Full support for all features
- **Outlook**: Tested on 2016, 2019, 365
- **Apple Mail**: iOS and macOS support
- **Yahoo Mail**: Full compatibility
- **Thunderbird**: Basic support

This email design system ensures consistent, professional communication across all SpeakUp touchpoints while maintaining the brand's modern, clean aesthetic.