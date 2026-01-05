<?php

namespace App\Enums;

enum Country: string
{
    // Middle East & Gulf Countries
    case SAUDI_ARABIA = 'saudi_arabia';
    case UAE = 'uae';
    case QATAR = 'qatar';
    case KUWAIT = 'kuwait';
    case BAHRAIN = 'bahrain';
    case OMAN = 'oman';
    case YEMEN = 'yemen';
    case LEBANON = 'lebanon';
    case JORDAN = 'jordan';
    case SYRIA = 'syria';
    case IRAQ = 'iraq';
    case IRAN = 'iran';
    case TURKEY = 'turkey';
    case ISRAEL = 'israel';
    case PALESTINE = 'palestine';

    // North Africa
    case EGYPT = 'egypt';
    case LIBYA = 'libya';
    case TUNISIA = 'tunisia';
    case ALGERIA = 'algeria';
    case MOROCCO = 'morocco';
    case SUDAN = 'sudan';
    case SOUTH_SUDAN = 'south_sudan';

    // South Asia
    case INDIA = 'india';
    case PAKISTAN = 'pakistan';
    case BANGLADESH = 'bangladesh';
    case SRI_LANKA = 'sri_lanka';
    case NEPAL = 'nepal';
    case BHUTAN = 'bhutan';
    case MALDIVES = 'maldives';
    case AFGHANISTAN = 'afghanistan';

    // Southeast Asia
    case THAILAND = 'thailand';
    case VIETNAM = 'vietnam';
    case INDONESIA = 'indonesia';
    case MALAYSIA = 'malaysia';
    case SINGAPORE = 'singapore';
    case PHILIPPINES = 'philippines';
    case CAMBODIA = 'cambodia';
    case LAOS = 'laos';
    case MYANMAR = 'myanmar';
    case BRUNEI = 'brunei';
    case TIMOR_LESTE = 'timor_leste';

    // East Asia
    case CHINA = 'china';
    case JAPAN = 'japan';
    case SOUTH_KOREA = 'south_korea';
    case NORTH_KOREA = 'north_korea';
    case MONGOLIA = 'mongolia';
    case TAIWAN = 'taiwan';
    case HONG_KONG = 'hong_kong';
    case MACAU = 'macau';

    // Europe - Western
    case UNITED_KINGDOM = 'united_kingdom';
    case IRELAND = 'ireland';
    case FRANCE = 'france';
    case GERMANY = 'germany';
    case ITALY = 'italy';
    case SPAIN = 'spain';
    case PORTUGAL = 'portugal';
    case NETHERLANDS = 'netherlands';
    case BELGIUM = 'belgium';
    case SWITZERLAND = 'switzerland';
    case AUSTRIA = 'austria';
    case LUXEMBOURG = 'luxembourg';
    case MONACO = 'monaco';
    case LIECHTENSTEIN = 'liechtenstein';
    case ANDORRA = 'andorra';
    case SAN_MARINO = 'san_marino';
    case VATICAN_CITY = 'vatican_city';

    // Europe - Northern
    case NORWAY = 'norway';
    case SWEDEN = 'sweden';
    case DENMARK = 'denmark';
    case FINLAND = 'finland';
    case ICELAND = 'iceland';

    // Europe - Eastern
    case RUSSIA = 'russia';
    case POLAND = 'poland';
    case CZECH_REPUBLIC = 'czech_republic';
    case SLOVAKIA = 'slovakia';
    case HUNGARY = 'hungary';
    case ROMANIA = 'romania';
    case BULGARIA = 'bulgaria';
    case CROATIA = 'croatia';
    case SLOVENIA = 'slovenia';
    case SERBIA = 'serbia';
    case BOSNIA_AND_HERZEGOVINA = 'bosnia_and_herzegovina';
    case MONTENEGRO = 'montenegro';
    case NORTH_MACEDONIA = 'north_macedonia';
    case ALBANIA = 'albania';
    case KOSOVO = 'kosovo';
    case ESTONIA = 'estonia';
    case LATVIA = 'latvia';
    case LITHUANIA = 'lithuania';
    case BELARUS = 'belarus';
    case MOLDOVA = 'moldova';
    case UKRAINE = 'ukraine';
    case ARMENIA = 'armenia';
    case AZERBAIJAN = 'azerbaijan';
    case GEORGIA = 'georgia';
    case KAZAKHSTAN = 'kazakhstan';
    case KYRGYZSTAN = 'kyrgyzstan';
    case TAJIKISTAN = 'tajikistan';
    case TURKMENISTAN = 'turkmenistan';
    case UZBEKISTAN = 'uzbekistan';

    // Europe - Southern
    case GREECE = 'greece';
    case CYPRUS = 'cyprus';
    case MALTA = 'malta';

    // North America
    case UNITED_STATES = 'united_states';
    case CANADA = 'canada';
    case MEXICO = 'mexico';
    case GUATEMALA = 'guatemala';
    case BELIZE = 'belize';
    case EL_SALVADOR = 'el_salvador';
    case HONDURAS = 'honduras';
    case NICARAGUA = 'nicaragua';
    case COSTA_RICA = 'costa_rica';
    case PANAMA = 'panama';

    // Caribbean
    case CUBA = 'cuba';
    case JAMAICA = 'jamaica';
    case HAITI = 'haiti';
    case DOMINICAN_REPUBLIC = 'dominican_republic';
    case PUERTO_RICO = 'puerto_rico';
    case TRINIDAD_AND_TOBAGO = 'trinidad_and_tobago';
    case BARBADOS = 'barbados';
    case ANTIGUA_AND_BARBUDA = 'antigua_and_barbuda';
    case BAHAMAS = 'bahamas';
    case DOMINICA = 'dominica';
    case GRENADA = 'grenada';
    case SAINT_KITTS_AND_NEVIS = 'saint_kitts_and_nevis';
    case SAINT_LUCIA = 'saint_lucia';
    case SAINT_VINCENT_AND_THE_GRENADINES = 'saint_vincent_and_the_grenadines';

    // South America
    case BRAZIL = 'brazil';
    case ARGENTINA = 'argentina';
    case CHILE = 'chile';
    case COLOMBIA = 'colombia';
    case PERU = 'peru';
    case VENEZUELA = 'venezuela';
    case ECUADOR = 'ecuador';
    case BOLIVIA = 'bolivia';
    case PARAGUAY = 'paraguay';
    case URUGUAY = 'uruguay';
    case GUYANA = 'guyana';
    case SURINAME = 'suriname';

    // Africa - West
    case NIGERIA = 'nigeria';
    case GHANA = 'ghana';
    case SENEGAL = 'senegal';
    case MALI = 'mali';
    case BURKINA_FASO = 'burkina_faso';
    case NIGER = 'niger';
    case CHAD = 'chad';
    case CAMEROON = 'cameroon';
    case COTE_DIVOIRE = 'cote_divoire';
    case LIBERIA = 'liberia';
    case SIERRA_LEONE = 'sierra_leone';
    case GUINEA = 'guinea';
    case GUINEA_BISSAU = 'guinea_bissau';
    case GAMBIA = 'gambia';
    case CAPE_VERDE = 'cape_verde';
    case SAO_TOME_AND_PRINCIPE = 'sao_tome_and_principe';
    case EQUATORIAL_GUINEA = 'equatorial_guinea';
    case GABON = 'gabon';
    case CONGO = 'congo';
    case CENTRAL_AFRICAN_REPUBLIC = 'central_african_republic';
    case BENIN = 'benin';
    case MAURITANIA = 'mauritania';
    case TOGO = 'togo';

    // Africa - East
    case ETHIOPIA = 'ethiopia';
    case KENYA = 'kenya';
    case TANZANIA = 'tanzania';
    case UGANDA = 'uganda';
    case RWANDA = 'rwanda';
    case BURUNDI = 'burundi';
    case SOMALIA = 'somalia';
    case DJIBOUTI = 'djibouti';
    case ERITREA = 'eritrea';
    case MADAGASCAR = 'madagascar';
    case MAURITIUS = 'mauritius';
    case SEYCHELLES = 'seychelles';
    case COMOROS = 'comoros';
    case MALAWI = 'malawi';
    case ZAMBIA = 'zambia';
    case ZIMBABWE = 'zimbabwe';
    case BOTSWANA = 'botswana';
    case NAMIBIA = 'namibia';
    case SOUTH_AFRICA = 'south_africa';
    case LESOTHO = 'lesotho';
    case SWAZILAND = 'swaziland';
    case MOZAMBIQUE = 'mozambique';
    case ANGOLA = 'angola';

    // Oceania
    case AUSTRALIA = 'australia';
    case NEW_ZEALAND = 'new_zealand';
    case FIJI = 'fiji';
    case PAPUA_NEW_GUINEA = 'papua_new_guinea';
    case SOLOMON_ISLANDS = 'solomon_islands';
    case VANUATU = 'vanuatu';
    case SAMOA = 'samoa';
    case TONGA = 'tonga';
    case KIRIBATI = 'kiribati';
    case TUVALU = 'tuvalu';
    case NAURU = 'nauru';
    case PALAU = 'palau';
    case MARSHALL_ISLANDS = 'marshall_islands';
    case MICRONESIA = 'micronesia';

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
            // Middle East & Gulf Countries
            self::SAUDI_ARABIA => 'Saudi Arabia',
            self::UAE => 'United Arab Emirates',
            self::QATAR => 'Qatar',
            self::KUWAIT => 'Kuwait',
            self::BAHRAIN => 'Bahrain',
            self::OMAN => 'Oman',
            self::YEMEN => 'Yemen',
            self::LEBANON => 'Lebanon',
            self::JORDAN => 'Jordan',
            self::SYRIA => 'Syria',
            self::IRAQ => 'Iraq',
            self::IRAN => 'Iran',
            self::TURKEY => 'Turkey',
            self::ISRAEL => 'Israel',
            self::PALESTINE => 'Palestine',

            // North Africa
            self::EGYPT => 'Egypt',
            self::LIBYA => 'Libya',
            self::TUNISIA => 'Tunisia',
            self::ALGERIA => 'Algeria',
            self::MOROCCO => 'Morocco',
            self::SUDAN => 'Sudan',
            self::SOUTH_SUDAN => 'South Sudan',

            // South Asia
            self::INDIA => 'India',
            self::PAKISTAN => 'Pakistan',
            self::BANGLADESH => 'Bangladesh',
            self::SRI_LANKA => 'Sri Lanka',
            self::NEPAL => 'Nepal',
            self::BHUTAN => 'Bhutan',
            self::MALDIVES => 'Maldives',
            self::AFGHANISTAN => 'Afghanistan',

            // Southeast Asia
            self::THAILAND => 'Thailand',
            self::VIETNAM => 'Vietnam',
            self::INDONESIA => 'Indonesia',
            self::MALAYSIA => 'Malaysia',
            self::SINGAPORE => 'Singapore',
            self::PHILIPPINES => 'Philippines',
            self::CAMBODIA => 'Cambodia',
            self::LAOS => 'Laos',
            self::MYANMAR => 'Myanmar',
            self::BRUNEI => 'Brunei',
            self::TIMOR_LESTE => 'Timor-Leste',

            // East Asia
            self::CHINA => 'China',
            self::JAPAN => 'Japan',
            self::SOUTH_KOREA => 'South Korea',
            self::NORTH_KOREA => 'North Korea',
            self::MONGOLIA => 'Mongolia',
            self::TAIWAN => 'Taiwan',
            self::HONG_KONG => 'Hong Kong',
            self::MACAU => 'Macau',

            // Europe - Western
            self::UNITED_KINGDOM => 'United Kingdom',
            self::IRELAND => 'Ireland',
            self::FRANCE => 'France',
            self::GERMANY => 'Germany',
            self::ITALY => 'Italy',
            self::SPAIN => 'Spain',
            self::PORTUGAL => 'Portugal',
            self::NETHERLANDS => 'Netherlands',
            self::BELGIUM => 'Belgium',
            self::SWITZERLAND => 'Switzerland',
            self::AUSTRIA => 'Austria',
            self::LUXEMBOURG => 'Luxembourg',
            self::MONACO => 'Monaco',
            self::LIECHTENSTEIN => 'Liechtenstein',
            self::ANDORRA => 'Andorra',
            self::SAN_MARINO => 'San Marino',
            self::VATICAN_CITY => 'Vatican City',

            // Europe - Northern
            self::NORWAY => 'Norway',
            self::SWEDEN => 'Sweden',
            self::DENMARK => 'Denmark',
            self::FINLAND => 'Finland',
            self::ICELAND => 'Iceland',

            // Europe - Eastern
            self::RUSSIA => 'Russia',
            self::POLAND => 'Poland',
            self::CZECH_REPUBLIC => 'Czech Republic',
            self::SLOVAKIA => 'Slovakia',
            self::HUNGARY => 'Hungary',
            self::ROMANIA => 'Romania',
            self::BULGARIA => 'Bulgaria',
            self::CROATIA => 'Croatia',
            self::SLOVENIA => 'Slovenia',
            self::SERBIA => 'Serbia',
            self::BOSNIA_AND_HERZEGOVINA => 'Bosnia and Herzegovina',
            self::MONTENEGRO => 'Montenegro',
            self::NORTH_MACEDONIA => 'North Macedonia',
            self::ALBANIA => 'Albania',
            self::KOSOVO => 'Kosovo',
            self::ESTONIA => 'Estonia',
            self::LATVIA => 'Latvia',
            self::LITHUANIA => 'Lithuania',
            self::BELARUS => 'Belarus',
            self::MOLDOVA => 'Moldova',
            self::UKRAINE => 'Ukraine',
            self::ARMENIA => 'Armenia',
            self::AZERBAIJAN => 'Azerbaijan',
            self::GEORGIA => 'Georgia',
            self::KAZAKHSTAN => 'Kazakhstan',
            self::KYRGYZSTAN => 'Kyrgyzstan',
            self::TAJIKISTAN => 'Tajikistan',
            self::TURKMENISTAN => 'Turkmenistan',
            self::UZBEKISTAN => 'Uzbekistan',

            // Europe - Southern
            self::GREECE => 'Greece',
            self::CYPRUS => 'Cyprus',
            self::MALTA => 'Malta',

            // North America
            self::UNITED_STATES => 'United States',
            self::CANADA => 'Canada',
            self::MEXICO => 'Mexico',
            self::GUATEMALA => 'Guatemala',
            self::BELIZE => 'Belize',
            self::EL_SALVADOR => 'El Salvador',
            self::HONDURAS => 'Honduras',
            self::NICARAGUA => 'Nicaragua',
            self::COSTA_RICA => 'Costa Rica',
            self::PANAMA => 'Panama',

            // Caribbean
            self::CUBA => 'Cuba',
            self::JAMAICA => 'Jamaica',
            self::HAITI => 'Haiti',
            self::DOMINICAN_REPUBLIC => 'Dominican Republic',
            self::PUERTO_RICO => 'Puerto Rico',
            self::TRINIDAD_AND_TOBAGO => 'Trinidad and Tobago',
            self::BARBADOS => 'Barbados',
            self::ANTIGUA_AND_BARBUDA => 'Antigua and Barbuda',
            self::BAHAMAS => 'Bahamas',
            self::DOMINICA => 'Dominica',
            self::GRENADA => 'Grenada',
            self::SAINT_KITTS_AND_NEVIS => 'Saint Kitts and Nevis',
            self::SAINT_LUCIA => 'Saint Lucia',
            self::SAINT_VINCENT_AND_THE_GRENADINES => 'Saint Vincent and the Grenadines',

            // South America
            self::BRAZIL => 'Brazil',
            self::ARGENTINA => 'Argentina',
            self::CHILE => 'Chile',
            self::COLOMBIA => 'Colombia',
            self::PERU => 'Peru',
            self::VENEZUELA => 'Venezuela',
            self::ECUADOR => 'Ecuador',
            self::BOLIVIA => 'Bolivia',
            self::PARAGUAY => 'Paraguay',
            self::URUGUAY => 'Uruguay',
            self::GUYANA => 'Guyana',
            self::SURINAME => 'Suriname',

            // Africa - West
            self::NIGERIA => 'Nigeria',
            self::GHANA => 'Ghana',
            self::SENEGAL => 'Senegal',
            self::MALI => 'Mali',
            self::BURKINA_FASO => 'Burkina Faso',
            self::NIGER => 'Niger',
            self::CHAD => 'Chad',
            self::CAMEROON => 'Cameroon',
            self::COTE_DIVOIRE => 'Côte d\'Ivoire',
            self::LIBERIA => 'Liberia',
            self::SIERRA_LEONE => 'Sierra Leone',
            self::GUINEA => 'Guinea',
            self::GUINEA_BISSAU => 'Guinea-Bissau',
            self::GAMBIA => 'Gambia',
            self::CAPE_VERDE => 'Cape Verde',
            self::SAO_TOME_AND_PRINCIPE => 'São Tomé and Príncipe',
            self::EQUATORIAL_GUINEA => 'Equatorial Guinea',
            self::GABON => 'Gabon',
            self::CONGO => 'Congo',
            self::CENTRAL_AFRICAN_REPUBLIC => 'Central African Republic',
            self::BENIN => 'Benin',
            self::MAURITANIA => 'Mauritania',
            self::TOGO => 'Togo',

            // Africa - East
            self::ETHIOPIA => 'Ethiopia',
            self::KENYA => 'Kenya',
            self::TANZANIA => 'Tanzania',
            self::UGANDA => 'Uganda',
            self::RWANDA => 'Rwanda',
            self::BURUNDI => 'Burundi',
            self::SOMALIA => 'Somalia',
            self::DJIBOUTI => 'Djibouti',
            self::ERITREA => 'Eritrea',
            self::MADAGASCAR => 'Madagascar',
            self::MAURITIUS => 'Mauritius',
            self::SEYCHELLES => 'Seychelles',
            self::COMOROS => 'Comoros',
            self::MALAWI => 'Malawi',
            self::ZAMBIA => 'Zambia',
            self::ZIMBABWE => 'Zimbabwe',
            self::BOTSWANA => 'Botswana',
            self::NAMIBIA => 'Namibia',
            self::SOUTH_AFRICA => 'South Africa',
            self::LESOTHO => 'Lesotho',
            self::SWAZILAND => 'Eswatini',
            self::MOZAMBIQUE => 'Mozambique',
            self::ANGOLA => 'Angola',

            // Oceania
            self::AUSTRALIA => 'Australia',
            self::NEW_ZEALAND => 'New Zealand',
            self::FIJI => 'Fiji',
            self::PAPUA_NEW_GUINEA => 'Papua New Guinea',
            self::SOLOMON_ISLANDS => 'Solomon Islands',
            self::VANUATU => 'Vanuatu',
            self::SAMOA => 'Samoa',
            self::TONGA => 'Tonga',
            self::KIRIBATI => 'Kiribati',
            self::TUVALU => 'Tuvalu',
            self::NAURU => 'Nauru',
            self::PALAU => 'Palau',
            self::MARSHALL_ISLANDS => 'Marshall Islands',
            self::MICRONESIA => 'Micronesia',
        };
    }

    /**
     * Get the display name for the country (alias for getLabel).
     */
    public function getDisplayName(): string
    {
        return $this->getLabel();
    }

    /**
     * Get the description for the country.
     */
    public function getDescription(): string
    {
        return "Country: " . $this->getLabel();
    }

    public static function getOptions(): array
    {
        return array_map(function (self $country) {
            return [
                'value' => $country->value,
                'label' => $country->getLabel()
            ];
        }, self::cases());
    }
}
