<?php

namespace App\Enums;

enum Skill: string
{
    // Programming Languages
    case PHP = 'php';
    case JAVASCRIPT = 'javascript';
    case TYPESCRIPT = 'typescript';
    case PYTHON = 'python';
    case JAVA = 'java';
    case C_SHARP = 'c_sharp';
    case CPP = 'cpp';
    case RUBY = 'ruby';
    case GO = 'go';
    case RUST = 'rust';
    case SWIFT = 'swift';
    case KOTLIN = 'kotlin';
    case SCALA = 'scala';
    case PERL = 'perl';

    // Web Technologies
    case HTML = 'html';
    case CSS = 'css';
    case REACT = 'react';
    case VUE = 'vue';
    case ANGULAR = 'angular';
    case SVELTE = 'svelte';
    case NODE_JS = 'node_js';
    case EXPRESS = 'express';
    case LARAVEL = 'laravel';
    case DJANGO = 'django';
    case FLASK = 'flask';
    case RAILS = 'rails';
    case ASP_NET = 'asp_net';
    case SPRING = 'spring';

    // Databases
    case MYSQL = 'mysql';
    case POSTGRESQL = 'postgresql';
    case MONGODB = 'mongodb';
    case REDIS = 'redis';
    case ELASTICSEARCH = 'elasticsearch';
    case ORACLE = 'oracle';
    case SQL_SERVER = 'sql_server';
    case SQLITE = 'sqlite';
    case CASSANDRA = 'cassandra';

    // Cloud & DevOps
    case AWS = 'aws';
    case AZURE = 'azure';
    case GCP = 'gcp';
    case DOCKER = 'docker';
    case KUBERNETES = 'kubernetes';
    case JENKINS = 'jenkins';
    case GITLAB_CI = 'gitlab_ci';
    case GITHUB_ACTIONS = 'github_actions';
    case TERRAFORM = 'terraform';
    case ANSIBLE = 'ansible';
    case CHEF = 'chef';
    case PUPPET = 'puppet';

    // Mobile Development
    case REACT_NATIVE = 'react_native';
    case FLUTTER = 'flutter';
    case XAMARIN = 'xamarin';
    case IONIC = 'ionic';
    case CORDOVA = 'cordova';

    // Data Science & AI
    case MACHINE_LEARNING = 'machine_learning';
    case DEEP_LEARNING = 'deep_learning';
    case TENSORFLOW = 'tensorflow';
    case PYTORCH = 'pytorch';
    case PANDAS = 'pandas';
    case NUMPY = 'numpy';
    case SCIPY = 'scipy';
    case R = 'r';
    case MATLAB = 'matlab';

    // Design & UI/UX
    case PHOTOSHOP = 'photoshop';
    case ILLUSTRATOR = 'illustrator';
    case FIGMA = 'figma';
    case SKETCH = 'sketch';
    case ADOBE_XD = 'adobe_xd';
    case UI_DESIGN = 'ui_design';
    case UX_DESIGN = 'ux_design';
    case WEB_DESIGN = 'web_design';
    case GRAPHIC_DESIGN = 'graphic_design';

    // Project Management & Tools
    case AGILE = 'agile';
    case SCRUM = 'scrum';
    case KANBAN = 'kanban';
    case JIRA = 'jira';
    case CONFLUENCE = 'confluence';
    case TRELLO = 'trello';
    case ASANA = 'asana';
    case SLACK = 'slack';
    case MICROSOFT_TEAMS = 'microsoft_teams';

    // Business & Soft Skills
    case PROJECT_MANAGEMENT = 'project_management';
    case LEADERSHIP = 'leadership';
    case COMMUNICATION = 'communication';
    case PROBLEM_SOLVING = 'problem_solving';
    case TEAM_COLLABORATION = 'team_collaboration';
    case TIME_MANAGEMENT = 'time_management';
    case CRITICAL_THINKING = 'critical_thinking';
    case ADAPTABILITY = 'adaptability';

    // Marketing & Sales
    case DIGITAL_MARKETING = 'digital_marketing';
    case SEO = 'seo';
    case SEM = 'sem';
    case SOCIAL_MEDIA_MARKETING = 'social_media_marketing';
    case CONTENT_MARKETING = 'content_marketing';
    case EMAIL_MARKETING = 'email_marketing';
    case ANALYTICS = 'analytics';
    case SALES = 'sales';

    // Finance & Accounting
    case FINANCIAL_ANALYSIS = 'financial_analysis';
    case ACCOUNTING = 'accounting';
    case BOOKKEEPING = 'bookkeeping';
    case TAX_PREPARATION = 'tax_preparation';
    case AUDITING = 'auditing';
    case FINANCIAL_MODELING = 'financial_modeling';

    // Other Technical Skills
    case LINUX = 'linux';
    case BASH = 'bash';
    case POWERSHELL = 'powershell';
    case API_DEVELOPMENT = 'api_development';
    case MICROSERVICES = 'microservices';
    case REST_API = 'rest_api';
    case GRAPHQL = 'graphql';
    case SOAP = 'soap';
    case WEB_SERVICES = 'web_services';

    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', array_column(self::cases(), 'value'));
    }

    public static function getAllValues(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match($this) {
            self::PHP => 'PHP',
            self::JAVASCRIPT => 'JavaScript',
            self::TYPESCRIPT => 'TypeScript',
            self::PYTHON => 'Python',
            self::JAVA => 'Java',
            self::C_SHARP => 'C#',
            self::CPP => 'C++',
            self::RUBY => 'Ruby',
            self::GO => 'Go',
            self::RUST => 'Rust',
            self::SWIFT => 'Swift',
            self::KOTLIN => 'Kotlin',
            self::SCALA => 'Scala',
            self::PERL => 'Perl',
            self::HTML => 'HTML',
            self::CSS => 'CSS',
            self::REACT => 'React',
            self::VUE => 'Vue.js',
            self::ANGULAR => 'Angular',
            self::SVELTE => 'Svelte',
            self::NODE_JS => 'Node.js',
            self::EXPRESS => 'Express.js',
            self::LARAVEL => 'Laravel',
            self::DJANGO => 'Django',
            self::FLASK => 'Flask',
            self::RAILS => 'Ruby on Rails',
            self::ASP_NET => 'ASP.NET',
            self::SPRING => 'Spring Framework',
            self::MYSQL => 'MySQL',
            self::POSTGRESQL => 'PostgreSQL',
            self::MONGODB => 'MongoDB',
            self::REDIS => 'Redis',
            self::ELASTICSEARCH => 'Elasticsearch',
            self::ORACLE => 'Oracle',
            self::SQL_SERVER => 'SQL Server',
            self::SQLITE => 'SQLite',
            self::CASSANDRA => 'Cassandra',
            self::AWS => 'Amazon Web Services (AWS)',
            self::AZURE => 'Microsoft Azure',
            self::GCP => 'Google Cloud Platform (GCP)',
            self::DOCKER => 'Docker',
            self::KUBERNETES => 'Kubernetes',
            self::JENKINS => 'Jenkins',
            self::GITLAB_CI => 'GitLab CI/CD',
            self::GITHUB_ACTIONS => 'GitHub Actions',
            self::TERRAFORM => 'Terraform',
            self::ANSIBLE => 'Ansible',
            self::CHEF => 'Chef',
            self::PUPPET => 'Puppet',
            self::REACT_NATIVE => 'React Native',
            self::FLUTTER => 'Flutter',
            self::XAMARIN => 'Xamarin',
            self::IONIC => 'Ionic',
            self::CORDOVA => 'Cordova',
            self::MACHINE_LEARNING => 'Machine Learning',
            self::DEEP_LEARNING => 'Deep Learning',
            self::TENSORFLOW => 'TensorFlow',
            self::PYTORCH => 'PyTorch',
            self::PANDAS => 'Pandas',
            self::NUMPY => 'NumPy',
            self::SCIPY => 'SciPy',
            self::R => 'R',
            self::MATLAB => 'MATLAB',
            self::PHOTOSHOP => 'Adobe Photoshop',
            self::ILLUSTRATOR => 'Adobe Illustrator',
            self::FIGMA => 'Figma',
            self::SKETCH => 'Sketch',
            self::ADOBE_XD => 'Adobe XD',
            self::UI_DESIGN => 'UI Design',
            self::UX_DESIGN => 'UX Design',
            self::WEB_DESIGN => 'Web Design',
            self::GRAPHIC_DESIGN => 'Graphic Design',
            self::AGILE => 'Agile Methodology',
            self::SCRUM => 'Scrum',
            self::KANBAN => 'Kanban',
            self::JIRA => 'Jira',
            self::CONFLUENCE => 'Confluence',
            self::TRELLO => 'Trello',
            self::ASANA => 'Asana',
            self::SLACK => 'Slack',
            self::MICROSOFT_TEAMS => 'Microsoft Teams',
            self::PROJECT_MANAGEMENT => 'Project Management',
            self::LEADERSHIP => 'Leadership',
            self::COMMUNICATION => 'Communication',
            self::PROBLEM_SOLVING => 'Problem Solving',
            self::TEAM_COLLABORATION => 'Team Collaboration',
            self::TIME_MANAGEMENT => 'Time Management',
            self::CRITICAL_THINKING => 'Critical Thinking',
            self::ADAPTABILITY => 'Adaptability',
            self::DIGITAL_MARKETING => 'Digital Marketing',
            self::SEO => 'SEO (Search Engine Optimization)',
            self::SEM => 'SEM (Search Engine Marketing)',
            self::SOCIAL_MEDIA_MARKETING => 'Social Media Marketing',
            self::CONTENT_MARKETING => 'Content Marketing',
            self::EMAIL_MARKETING => 'Email Marketing',
            self::ANALYTICS => 'Analytics',
            self::SALES => 'Sales',
            self::FINANCIAL_ANALYSIS => 'Financial Analysis',
            self::ACCOUNTING => 'Accounting',
            self::BOOKKEEPING => 'Bookkeeping',
            self::TAX_PREPARATION => 'Tax Preparation',
            self::AUDITING => 'Auditing',
            self::FINANCIAL_MODELING => 'Financial Modeling',
            self::LINUX => 'Linux',
            self::BASH => 'Bash Scripting',
            self::POWERSHELL => 'PowerShell',
            self::API_DEVELOPMENT => 'API Development',
            self::MICROSERVICES => 'Microservices',
            self::REST_API => 'REST API',
            self::GRAPHQL => 'GraphQL',
            self::SOAP => 'SOAP',
            self::WEB_SERVICES => 'Web Services',
        };
    }

    public static function getOptions(): array
    {
        return array_map(function (self $skill) {
            return [
                'value' => $skill->value,
                'label' => $skill->getLabel()
            ];
        }, self::cases());
    }
}
