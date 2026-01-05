<?php

namespace App\Enums;

enum Nationality: string
{
    // Middle East & Gulf Countries
    case SAUDI = 'saudi';
    case EMIRATI = 'emirati';
    case QATARI = 'qatari';
    case KUWAITI = 'kuwaiti';
    case BAHRAINI = 'bahraini';
    case OMANI = 'omani';
    case YEMENI = 'yemeni';
    case LEBANESE = 'lebanese';
    case JORDANIAN = 'jordanian';
    case SYRIAN = 'syrian';
    case IRAQI = 'iraqi';
    case IRANIAN = 'iranian';
    case TURKISH = 'turkish';
    case ISRAELI = 'israeli';
    case PALESTINIAN = 'palestinian';

    // North Africa
    case EGYPTIAN = 'egyptian';
    case LIBYAN = 'libyan';
    case TUNISIAN = 'tunisian';
    case ALGERIAN = 'algerian';
    case MOROCCAN = 'moroccan';
    case SUDANESE = 'sudanese';
    case SOUTH_SUDANESE = 'south_sudanese';

    // South Asia
    case INDIAN = 'indian';
    case PAKISTANI = 'pakistani';
    case BANGLADESHI = 'bangladeshi';
    case SRI_LANKAN = 'sri_lankan';
    case NEPALESE = 'nepalese';
    case BHUTANESE = 'bhutanese';
    case MALDIVIAN = 'maldivian';
    case AFGHAN = 'afghan';

    // Southeast Asia
    case THAI = 'thai';
    case VIETNAMESE = 'vietnamese';
    case INDONESIAN = 'indonesian';
    case MALAYSIAN = 'malaysian';
    case SINGAPOREAN = 'singaporean';
    case FILIPINO = 'filipino';
    case CAMBODIAN = 'cambodian';
    case LAOTIAN = 'laotian';
    case MYANMAR = 'myanmar';
    case BRUNEIAN = 'bruneian';
    case TIMORESE = 'timorese';

    // East Asia
    case CHINESE = 'chinese';
    case JAPANESE = 'japanese';
    case SOUTH_KOREAN = 'south_korean';
    case NORTH_KOREAN = 'north_korean';
    case MONGOLIAN = 'mongolian';
    case TAIWANESE = 'taiwanese';
    case HONG_KONGER = 'hong_konger';
    case MACANESE = 'macanese';

    // Europe - Western
    case BRITISH = 'british';
    case IRISH = 'irish';
    case FRENCH = 'french';
    case GERMAN = 'german';
    case ITALIAN = 'italian';
    case SPANISH = 'spanish';
    case PORTUGUESE = 'portuguese';
    case DUTCH = 'dutch';
    case BELGIAN = 'belgian';
    case SWISS = 'swiss';
    case AUSTRIAN = 'austrian';
    case LUXEMBOURGER = 'luxembourger';
    case MONACAN = 'monacan';
    case LIECHTENSTEINER = 'liechtensteiner';
    case ANDORRAN = 'andorran';
    case SAN_MARINESE = 'san_marinese';
    case VATICAN = 'vatican';

    // Europe - Northern
    case NORWEGIAN = 'norwegian';
    case SWEDISH = 'swedish';
    case DANISH = 'danish';
    case FINNISH = 'finnish';
    case ICELANDIC = 'icelandic';

    // Europe - Eastern
    case RUSSIAN = 'russian';
    case POLISH = 'polish';
    case CZECH = 'czech';
    case SLOVAK = 'slovak';
    case HUNGARIAN = 'hungarian';
    case ROMANIAN = 'romanian';
    case BULGARIAN = 'bulgarian';
    case CROATIAN = 'croatian';
    case SLOVENIAN = 'slovenian';
    case SERBIAN = 'serbian';
    case BOSNIAN = 'bosnian';
    case MONTENEGRIN = 'montenegrin';
    case MACEDONIAN = 'macedonian';
    case ALBANIAN = 'albanian';
    case KOSOVAR = 'kosovar';
    case ESTONIAN = 'estonian';
    case LATVIAN = 'latvian';
    case LITHUANIAN = 'lithuanian';
    case BELARUSIAN = 'belarusian';
    case MOLDOVAN = 'moldovan';
    case UKRAINIAN = 'ukrainian';
    case ARMENIAN = 'armenian';
    case AZERBAIJANI = 'azerbaijani';
    case GEORGIAN = 'georgian';
    case KAZAKH = 'kazakh';
    case KYRGYZ = 'kyrgyz';
    case TAJIK = 'tajik';
    case TURKMEN = 'turkmen';
    case UZBEK = 'uzbek';

    // Europe - Southern
    case GREEK = 'greek';
    case CYPRIOT = 'cypriot';
    case MALTESE = 'maltese';

    // North America
    case AMERICAN = 'american';
    case CANADIAN = 'canadian';
    case MEXICAN = 'mexican';
    case GUATEMALAN = 'guatemalan';
    case BELIZEAN = 'belizean';
    case SALVADORAN = 'salvadoran';
    case HONDURAN = 'honduran';
    case NICARAGUAN = 'nicaraguan';
    case COSTA_RICAN = 'costa_rican';
    case PANAMANIAN = 'panamanian';

    // Caribbean
    case CUBAN = 'cuban';
    case JAMAICAN = 'jamaican';
    case HAITIAN = 'haitian';
    case DOMINICAN = 'dominican';
    case PUERTO_RICAN = 'puerto_rican';
    case TRINIDADIAN = 'trinidadian';
    case BARBADIAN = 'barbadian';
    case ANTIGUAN = 'antiguan';
    case BAHAMIAN = 'bahamian';
    case DOMINICAN_DOMINICA = 'dominican_dominica';
    case GRENADIAN = 'grenadian';
    case KITTIAN = 'kittian';
    case SAINT_LUCIAN = 'saint_lucian';
    case VINCENTIAN = 'vincentian';

    // South America
    case BRAZILIAN = 'brazilian';
    case ARGENTINE = 'argentine';
    case CHILEAN = 'chilean';
    case COLOMBIAN = 'colombian';
    case PERUVIAN = 'peruvian';
    case VENEZUELAN = 'venezuelan';
    case ECUADORIAN = 'ecuadorian';
    case BOLIVIAN = 'bolivian';
    case PARAGUAYAN = 'paraguayan';
    case URUGUAYAN = 'uruguayan';
    case GUYANESE = 'guyanese';
    case SURINAMESE = 'surinamese';

    // Africa - West
    case NIGERIAN = 'nigerian';
    case GHANAIAN = 'ghanaian';
    case SENEGALESE = 'senegalese';
    case MALIAN = 'malian';
    case BURKINABE = 'burkinabe';
    case NIGERIEN = 'nigerien';
    case CHADIAN = 'chadian';
    case CAMEROONIAN = 'cameroonian';
    case IVORIAN = 'ivorian';
    case LIBERIAN = 'liberian';
    case SIERRA_LEONEAN = 'sierra_leonean';
    case GUINEAN = 'guinean';
    case GUINEA_BISSAUAN = 'guinea_bissauan';
    case GAMBIAN = 'gambian';
    case CAPE_VERDEAN = 'cape_verdean';
    case SAO_TOMEAN = 'sao_tomean';
    case EQUATORIAL_GUINEAN = 'equatorial_guinean';
    case GABONESE = 'gabonese';
    case CONGOLESE = 'congolese';
    case CENTRAL_AFRICAN = 'central_african';
    case BENINESE = 'beninese';
    case MAURITANIAN = 'mauritanian';
    case TOGOLESE = 'togolese';

    // Africa - East
    case ETHIOPIAN = 'ethiopian';
    case KENYAN = 'kenyan';
    case TANZANIAN = 'tanzanian';
    case UGANDAN = 'ugandan';
    case RWANDAN = 'rwandan';
    case BURUNDIAN = 'burundian';
    case SOMALI = 'somali';
    case DJIBOUTIAN = 'djiboutian';
    case ERITREAN = 'eritrean';
    case MALAGASY = 'malagasy';
    case MAURITIAN = 'mauritian';
    case SEYCHELLOIS = 'seychellois';
    case COMORAN = 'comoran';
    case MALAWIAN = 'malawian';
    case ZAMBIAN = 'zambian';
    case ZIMBABWEAN = 'zimbabwean';
    case MOTSWANA = 'motswana';
    case NAMIBIAN = 'namibian';
    case SOUTH_AFRICAN = 'south_african';
    case BASOTHO = 'basotho';
    case SWAZI = 'swazi';
    case MOZAMBICAN = 'mozambican';
    case ANGOLAN = 'angolan';

    // Oceania
    case AUSTRALIAN = 'australian';
    case NEW_ZEALANDER = 'new_zealander';
    case FIJIAN = 'fijian';
    case PAPUA_NEW_GUINEAN = 'papua_new_guinean';
    case SOLOMON_ISLANDER = 'solomon_islander';
    case NI_VANUATU = 'ni_vanuatu';
    case SAMOAN = 'samoan';
    case TONGAN = 'tongan';
    case KIRIBATI = 'kiribati';
    case TUVALUAN = 'tuvaluan';
    case NAURUAN = 'nauruan';
    case PALAUAN = 'palauan';
    case MARSHALLESE = 'marshalese';
    case MICRONESIAN = 'micronesian';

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
            self::SAUDI => 'Saudi',
            self::EMIRATI => 'Emirati',
            self::QATARI => 'Qatari',
            self::KUWAITI => 'Kuwaiti',
            self::BAHRAINI => 'Bahraini',
            self::OMANI => 'Omani',
            self::YEMENI => 'Yemeni',
            self::LEBANESE => 'Lebanese',
            self::JORDANIAN => 'Jordanian',
            self::SYRIAN => 'Syrian',
            self::IRAQI => 'Iraqi',
            self::IRANIAN => 'Iranian',
            self::TURKISH => 'Turkish',
            self::ISRAELI => 'Israeli',
            self::PALESTINIAN => 'Palestinian',

            // North Africa
            self::EGYPTIAN => 'Egyptian',
            self::LIBYAN => 'Libyan',
            self::TUNISIAN => 'Tunisian',
            self::ALGERIAN => 'Algerian',
            self::MOROCCAN => 'Moroccan',
            self::SUDANESE => 'Sudanese',
            self::SOUTH_SUDANESE => 'South Sudanese',

            // South Asia
            self::INDIAN => 'Indian',
            self::PAKISTANI => 'Pakistani',
            self::BANGLADESHI => 'Bangladeshi',
            self::SRI_LANKAN => 'Sri Lankan',
            self::NEPALESE => 'Nepalese',
            self::BHUTANESE => 'Bhutanese',
            self::MALDIVIAN => 'Maldivian',
            self::AFGHAN => 'Afghan',

            // Southeast Asia
            self::THAI => 'Thai',
            self::VIETNAMESE => 'Vietnamese',
            self::INDONESIAN => 'Indonesian',
            self::MALAYSIAN => 'Malaysian',
            self::SINGAPOREAN => 'Singaporean',
            self::FILIPINO => 'Filipino',
            self::CAMBODIAN => 'Cambodian',
            self::LAOTIAN => 'Laotian',
            self::MYANMAR => 'Myanmar',
            self::BRUNEIAN => 'Bruneian',
            self::TIMORESE => 'Timorese',

            // East Asia
            self::CHINESE => 'Chinese',
            self::JAPANESE => 'Japanese',
            self::SOUTH_KOREAN => 'South Korean',
            self::NORTH_KOREAN => 'North Korean',
            self::MONGOLIAN => 'Mongolian',
            self::TAIWANESE => 'Taiwanese',
            self::HONG_KONGER => 'Hong Konger',
            self::MACANESE => 'Macanese',

            // Europe - Western
            self::BRITISH => 'British',
            self::IRISH => 'Irish',
            self::FRENCH => 'French',
            self::GERMAN => 'German',
            self::ITALIAN => 'Italian',
            self::SPANISH => 'Spanish',
            self::PORTUGUESE => 'Portuguese',
            self::DUTCH => 'Dutch',
            self::BELGIAN => 'Belgian',
            self::SWISS => 'Swiss',
            self::AUSTRIAN => 'Austrian',
            self::LUXEMBOURGER => 'Luxembourger',
            self::MONACAN => 'Monacan',
            self::LIECHTENSTEINER => 'Liechtensteiner',
            self::ANDORRAN => 'Andorran',
            self::SAN_MARINESE => 'San Marinese',
            self::VATICAN => 'Vatican',

            // Europe - Northern
            self::NORWEGIAN => 'Norwegian',
            self::SWEDISH => 'Swedish',
            self::DANISH => 'Danish',
            self::FINNISH => 'Finnish',
            self::ICELANDIC => 'Icelandic',

            // Europe - Eastern
            self::RUSSIAN => 'Russian',
            self::POLISH => 'Polish',
            self::CZECH => 'Czech',
            self::SLOVAK => 'Slovak',
            self::HUNGARIAN => 'Hungarian',
            self::ROMANIAN => 'Romanian',
            self::BULGARIAN => 'Bulgarian',
            self::CROATIAN => 'Croatian',
            self::SLOVENIAN => 'Slovenian',
            self::SERBIAN => 'Serbian',
            self::BOSNIAN => 'Bosnian',
            self::MONTENEGRIN => 'Montenegrin',
            self::MACEDONIAN => 'Macedonian',
            self::ALBANIAN => 'Albanian',
            self::KOSOVAR => 'Kosovar',
            self::ESTONIAN => 'Estonian',
            self::LATVIAN => 'Latvian',
            self::LITHUANIAN => 'Lithuanian',
            self::BELARUSIAN => 'Belarusian',
            self::MOLDOVAN => 'Moldovan',
            self::UKRAINIAN => 'Ukrainian',
            self::ARMENIAN => 'Armenian',
            self::AZERBAIJANI => 'Azerbaijani',
            self::GEORGIAN => 'Georgian',
            self::KAZAKH => 'Kazakh',
            self::KYRGYZ => 'Kyrgyz',
            self::TAJIK => 'Tajik',
            self::TURKMEN => 'Turkmen',
            self::UZBEK => 'Uzbek',

            // Europe - Southern
            self::GREEK => 'Greek',
            self::CYPRIOT => 'Cypriot',
            self::MALTESE => 'Maltese',

            // North America
            self::AMERICAN => 'American',
            self::CANADIAN => 'Canadian',
            self::MEXICAN => 'Mexican',
            self::GUATEMALAN => 'Guatemalan',
            self::BELIZEAN => 'Belizean',
            self::SALVADORAN => 'Salvadoran',
            self::HONDURAN => 'Honduran',
            self::NICARAGUAN => 'Nicaraguan',
            self::COSTA_RICAN => 'Costa Rican',
            self::PANAMANIAN => 'Panamanian',

            // Caribbean
            self::CUBAN => 'Cuban',
            self::JAMAICAN => 'Jamaican',
            self::HAITIAN => 'Haitian',
            self::DOMINICAN => 'Dominican',
            self::PUERTO_RICAN => 'Puerto Rican',
            self::TRINIDADIAN => 'Trinidadian',
            self::BARBADIAN => 'Barbadian',
            self::ANTIGUAN => 'Antiguan',
            self::BAHAMIAN => 'Bahamian',
            self::DOMINICAN_DOMINICA => 'Dominican',
            self::GRENADIAN => 'Grenadian',
            self::KITTIAN => 'Kittian',
            self::SAINT_LUCIAN => 'Saint Lucian',
            self::VINCENTIAN => 'Vincentian',

            // South America
            self::BRAZILIAN => 'Brazilian',
            self::ARGENTINE => 'Argentine',
            self::CHILEAN => 'Chilean',
            self::COLOMBIAN => 'Colombian',
            self::PERUVIAN => 'Peruvian',
            self::VENEZUELAN => 'Venezuelan',
            self::ECUADORIAN => 'Ecuadorian',
            self::BOLIVIAN => 'Bolivian',
            self::PARAGUAYAN => 'Paraguayan',
            self::URUGUAYAN => 'Uruguayan',
            self::GUYANESE => 'Guyanese',
            self::SURINAMESE => 'Surinamese',

            // Africa - West
            self::NIGERIAN => 'Nigerian',
            self::GHANAIAN => 'Ghanaian',
            self::SENEGALESE => 'Senegalese',
            self::MALIAN => 'Malian',
            self::BURKINABE => 'Burkinabe',
            self::NIGERIEN => 'Nigerien',
            self::CHADIAN => 'Chadian',
            self::CAMEROONIAN => 'Cameroonian',
            self::IVORIAN => 'Ivorian',
            self::LIBERIAN => 'Liberian',
            self::SIERRA_LEONEAN => 'Sierra Leonean',
            self::GUINEAN => 'Guinean',
            self::GUINEA_BISSAUAN => 'Guinea-Bissauan',
            self::GAMBIAN => 'Gambian',
            self::CAPE_VERDEAN => 'Cape Verdean',
            self::SAO_TOMEAN => 'São Toméan',
            self::EQUATORIAL_GUINEAN => 'Equatorial Guinean',
            self::GABONESE => 'Gabonese',
            self::CONGOLESE => 'Congolese',
            self::CENTRAL_AFRICAN => 'Central African',
            self::BENINESE => 'Beninese',
            self::MAURITANIAN => 'Mauritanian',
            self::TOGOLESE => 'Togolese',

            // Africa - East
            self::ETHIOPIAN => 'Ethiopian',
            self::KENYAN => 'Kenyan',
            self::TANZANIAN => 'Tanzanian',
            self::UGANDAN => 'Ugandan',
            self::RWANDAN => 'Rwandan',
            self::BURUNDIAN => 'Burundian',
            self::SOMALI => 'Somali',
            self::DJIBOUTIAN => 'Djiboutian',
            self::ERITREAN => 'Eritrean',
            self::MALAGASY => 'Malagasy',
            self::MAURITIAN => 'Mauritian',
            self::SEYCHELLOIS => 'Seychellois',
            self::COMORAN => 'Comoran',
            self::MALAWIAN => 'Malawian',
            self::ZAMBIAN => 'Zambian',
            self::ZIMBABWEAN => 'Zimbabwean',
            self::MOTSWANA => 'Motswana',
            self::NAMIBIAN => 'Namibian',
            self::SOUTH_AFRICAN => 'South African',
            self::BASOTHO => 'Basotho',
            self::SWAZI => 'Swazi',
            self::MOZAMBICAN => 'Mozambican',
            self::ANGOLAN => 'Angolan',

            // Oceania
            self::AUSTRALIAN => 'Australian',
            self::NEW_ZEALANDER => 'New Zealander',
            self::FIJIAN => 'Fijian',
            self::PAPUA_NEW_GUINEAN => 'Papua New Guinean',
            self::SOLOMON_ISLANDER => 'Solomon Islander',
            self::NI_VANUATU => 'Ni-Vanuatu',
            self::SAMOAN => 'Samoan',
            self::TONGAN => 'Tongan',
            self::KIRIBATI => 'Kiribati',
            self::TUVALUAN => 'Tuvaluan',
            self::NAURUAN => 'Nauruan',
            self::PALAUAN => 'Palauan',
            self::MARSHALLESE => 'Marshallese',
            self::MICRONESIAN => 'Micronesian',
        };
    }

    /**
     * Get the display name for the nationality (alias for getLabel).
     */
    public function getDisplayName(): string
    {
        return $this->getLabel();
    }

    /**
     * Get the description for the nationality.
     */
    public function getDescription(): string
    {
        return "Nationality: " . $this->getLabel();
    }

    public static function getOptions(): array
    {
        return array_map(function (self $nationality) {
            return [
                'value' => $nationality->value,
                'label' => $nationality->getLabel()
            ];
        }, self::cases());
    }
}

