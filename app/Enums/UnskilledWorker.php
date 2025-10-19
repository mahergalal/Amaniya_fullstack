<?php

namespace App\Enums;

/**
 * Unskilled Worker Enum
 * 
 * Defines unskilled worker occupations and positions.
 * These are entry-level or manual labor positions requiring minimal formal education.
 * 
 * @OA\Schema(
 *     schema="UnskilledWorker",
 *     type="string",
 *     description="Unskilled worker occupations and positions"
 * )
 */
enum UnskilledWorker: string
{
    // Agriculture & Farming
    case FIELD_CROP_AND_VEGETABLE_GROWER = 'field_crop_and_vegetable_grower';
    case TREE_AND_SHRUB_CROP_GROWER = 'tree_and_shrub_crop_grower';
    case PALM_FARMER = 'palm_farmer';
    case FLORIST = 'florist';
    case HORTICULTURIST = 'horticulturist';
    case MIXED_CROP_GROWER = 'mixed_crop_grower';
    case LIVESTOCK_AND_DAIRY_FARMER = 'livestock_and_dairy_farmer';
    case SHEPHERD = 'shepherd';
    case POULTRY_PRODUCER = 'poultry_producer';
    case BEEKEEPER = 'beekeeper';
    case SILKWORM_FARMER = 'silkworm_farmer';
    case BIRD_BREEDER = 'bird_breeder';
    case CROP_AND_ANIMAL_FARMER = 'crop_and_animal_farmer';
    case SKILLED_FORESTER = 'skilled_forester';
    case AQUACULTURE_WORKER = 'aquaculture_worker';
    case INLAND_FISHER = 'inland_fisher';
    case SEA_FISHER = 'sea_fisher';
    case BOATMASTER = 'boatmaster';
    case HUNTER = 'hunter';

    // Construction & Building
    case HOUSE_BUILDER = 'house_builder';
    case BRICKLAYER = 'bricklayer';
    case BRICK_MASON = 'brick_mason';
    case STONEMASON = 'stonemason';
    case STONE_WORKER = 'stone_worker';
    case STONE_SORTER = 'stone_sorter';
    case STONE_CARVER = 'stone_carver';
    case STONE_DECORATOR = 'stone_decorator';
    case MARBLE_STONE_CUTTER = 'marble_stone_cutter';
    case CONCRETE_MASON = 'concrete_mason';
    case CONCRETE_STRUCTURE_MASON = 'concrete_structure_mason';
    case JOINER = 'joiner';
    case WOODWORKER = 'woodworker';
    case DECORATIVE_WOODWORKER = 'decorative_woodworker';
    case FURNITURE_WOODWORKER = 'furniture_woodworker';
    case WOOD_CARVER = 'wood_carver';
    case KITCHEN_FITTER = 'kitchen_fitter';
    case CARPENTER = 'carpenter';
    case CONSTRUCTION_CARPENTER = 'construction_carpenter';
    case SHIPWRIGHT = 'shipwright';
    case CARPENTRY_WORK_SUPERVISOR = 'carpentry_work_supervisor';
    case WOODWORKER_SUPERVISOR = 'woodworker_supervisor';
    case SCAFFOLDER = 'scaffolder';
    case SCAFFOLDER_SUPERVISOR = 'scaffolder_supervisor';
    case ASPHALT_ROOFER = 'asphalt_roofer';
    case CEILING_FIXER = 'ceiling_fixer';
    case CARPET_LAYER = 'carpet_layer';
    case TILE_LAYER = 'tile_layer';
    case MOSAIC_FITTER = 'mosaic_fitter';
    case PLASTERER = 'plasterer';
    case INSULATION_WORKER = 'insulation_worker';
    case BUILDING_INSULATION_WORKER = 'building_insulation_worker';
    case PIPE_INSULATION_WORKER = 'pipe_insulation_worker';
    case ELECTRIC_INSULATION_WORKER = 'electric_insulation_worker';
    case BOILER_INSULATION_WORKER = 'boiler_insulation_worker';
    case GLAZIER = 'glazier';
    case VEHICLE_GLASS_INSTALLER = 'vehicle_glass_installer';
    case GAS_FITTER = 'gas_fitter';
    case PIPE_FITTER = 'pipe_fitter';
    case GAS_TURBINE_FITTER = 'gas_turbine_fitter';
    case PLUMBER = 'plumber';
    case SEWAGE_PIPELAYER = 'sewage_pipelayer';
    case AIR_CONDITIONING_MECHANIC = 'air_conditioning_mechanic';
    case AUTOMOTIVE_AIR_CONDITIONING_MECHANIC = 'automotive_air_conditioning_mechanic';
    case CENTRAL_AIR_COOLING_MECHANIC = 'central_air_cooling_mechanic';
    case REFRIGERATION_MECHANIC = 'refrigeration_mechanic';
    case PAINTER = 'painter';
    case BUILDING_PAINTER = 'building_painter';
    case WOOD_PAINTER = 'wood_painter';
    case SHIP_PAINTER = 'ship_painter';
    case SPRAY_PAINTER = 'spray_painter';
    case AUTOMOTIVE_SPRAY_PAINTER = 'automotive_spray_painter';
    case METAL_SPRAY_PAINTER = 'metal_spray_painter';
    case METAL_SPRAY_PAINTER_SUPERVISOR = 'metal_spray_painter_supervisor';
    case CHIMNEY_SWEEPER = 'chimney_sweeper';
    case BUILDING_EXTERIOR_CLEANER = 'building_exterior_cleaner';

    // Manufacturing & Metal Work
    case MOULDER_AND_COREMAKER = 'moulder_and_coremaker';
    case WELDER = 'welder';
    case ARC_WELDER = 'arc_welder';
    case OXYGEN_WELDER = 'oxygen_welder';
    case TIG_WELDER = 'tig_welder';
    case MIG_WELDER = 'mig_welder';
    case WELDING_SUPERVISOR = 'welding_supervisor';
    case WELDING_INSPECTOR = 'welding_inspector';
    case SHEET_METAL_WORKER = 'sheet_metal_worker';
    case TINSMITH = 'tinsmith';
    case COPPERSMITH = 'coppersmith';
    case METAL_STRUCTURE_MAKER = 'metal_structure_maker';
    case METAL_DOORS_MAKER = 'metal_doors_maker';
    case ALUMINIUM_FABRICATOR = 'aluminium_fabricator';
    case ALUMINIUM_FITTER = 'aluminium_fitter';
    case ALUMINIUM_DOORS_MAKER = 'aluminium_doors_maker';
    case STEEL_FIXER = 'steel_fixer';
    case METAL_STRUCTURE_INSTALLATION_WORKER = 'metal_structure_installation_worker';
    case RIGGER = 'rigger';
    case BLACKSMITH = 'blacksmith';
    case GUNSMITH = 'gunsmith';
    case LOCKSMITH = 'locksmith';
    case DIE_MAKER = 'die_maker';
    case TURNER = 'turner';
    case MILLING_MACHINE_OPERATOR = 'milling_machine_operator';
    case ENGINE_CYLINDERS_TURNER = 'engine_cylinders_turner';
    case TURNING_WORK_SUPERVISOR = 'turning_work_supervisor';
    case MACHINE_TOOL_OPERATOR = 'machine_tool_operator';
    case MACHINE_OPERATOR_SUPERVISOR = 'machine_operator_supervisor';
    case CASTING_MACHINE_OPERATOR = 'casting_machine_operator';
    case TOOL_GRINDER_AND_SHARPENER = 'tool_grinder_and_sharpener';
    case GRINDING_WORKER = 'grinding_worker';

    // Vehicle Mechanics
    case VEHICLE_MECHANIC = 'vehicle_mechanic';
    case HEAVY_VEHICLE_MECHANIC = 'heavy_vehicle_mechanic';
    case BRAKES_MECHANIC = 'brakes_mechanic';
    case INJECTION_PUMP_MECHANIC = 'injection_pump_mechanic';
    case EXHAUST_SYSTEM_MECHANIC = 'exhaust_system_mechanic';
    case WHEEL_AND_BALANCING_MECHANIC = 'wheel_and_balancing_mechanic';
    case RADIATOR_MECHANIC = 'radiator_mechanic';
    case SUSPENSION_MECHANIC = 'suspension_mechanic';
    case AUTO_BODY_REPAIRER = 'auto_body_repairer';
    case TYRE_REPAIRER = 'tyre_repairer';
    case VEHICLE_MAINTENANCE_SUPERVISOR = 'vehicle_maintenance_supervisor';
    case AIRFRAME_MECHANIC = 'airframe_mechanic';
    case AIRCRAFT_ENGINE_MECHANIC = 'aircraft_engine_mechanic';
    case TURBINE_ENGINE_MECHANIC = 'turbine_engine_mechanic';
    case AGRICULTURAL_MECHANIC = 'agricultural_mechanic';
    case TURBINE_MECHANIC = 'turbine_mechanic';
    case HYDRAULIC_TURBINE_MECHANIC = 'hydraulic_turbine_mechanic';
    case STEAM_TURBINE_MECHANIC = 'steam_turbine_mechanic';
    case INDUSTRIAL_MAINTENANCE_MECHANIC = 'industrial_maintenance_mechanic';
    case INDUSTRIAL_EQUIPMENT_MECHANIC = 'industrial_equipment_mechanic';
    case COMPRESSOR_MECHANIC = 'compressor_mechanic';
    case TRAIN_FITTER = 'train_fitter';
    case BICYCLE_MECHANIC = 'bicycle_mechanic';
    case PRECISION_INSTRUMENT_MAKER = 'precision_instrument_maker';
    case MEASURING_INSTRUMENTS_MECHANIC = 'measuring_instruments_mechanic';
    case WATCHMAKER = 'watchmaker';
    case WATCH_REPAIRER = 'watch_repairer';
    case MUSICAL_INSTRUMENT_MAKER = 'musical_instrument_maker';
    case JEWELLER = 'jeweller';
    case GOLDSMITH = 'goldsmith';
    case POTTER = 'potter';
    case GLASS_MAKER = 'glass_maker';
    case GLASS_BLOWER = 'glass_blower';
    case GLASS_CARVER = 'glass_carver';
    case GLASS_POLISHER = 'glass_polisher';
    case LENS_MAKER = 'lens_maker';
    case DECORATIVE_PAINTER = 'decorative_painter';
    case CERAMIC_PAINTER = 'ceramic_painter';
    case ENGRAVER = 'engraver';
    case METAL_ETCHER = 'metal_etcher';
    case CERAMIC_CARVER = 'ceramic_carver';
    case STAMP_CARVER = 'stamp_carver';
    case WEAVER = 'weaver';
    case HANDICRAFT_KNITTER = 'handicraft_knitter';
    case FISHING_NET_MAKER = 'fishing_net_maker';
    case TYPESETTER = 'typesetter';
    case PLATE_PRINTING_MAKER = 'plate_printing_maker';
    case PRINTING_PRESS_MACHINE_OPERATOR = 'printing_press_machine_operator';
    case REPROGRAPHICS_MACHINE_OPERATOR = 'reprographics_machine_operator';
    case PRINTING_SILK_MACHINE_OPERATOR = 'printing_silk_machine_operator';
    case PRINTER = 'printer';
    case PRINTER_WORK_SUPERVISOR = 'printer_work_supervisor';
    case BLOCK_PRINTER = 'block_printer';
    case BOOKBINDER = 'bookbinder';
    case MANUAL_BOOK_EMBOSSER = 'manual_book_embosser';
    case BOOKBINDING_MACHINE_OPERATOR = 'bookbinding_machine_operator';

    // Electrical Work
    case ELECTRICIAN = 'electrician';
    case ELEVATOR_ELECTRICIAN = 'elevator_electrician';
    case APPLIANCE_ELECTRICIAN = 'appliance_electrician';
    case INDUSTRIAL_ELECTRICIAN = 'industrial_electrician';
    case DISTRIBUTION_ELECTRICIAN = 'distribution_electrician';
    case POWER_PLANT_ELECTRICIAN = 'power_plant_electrician';
    case CONTROL_PANEL_ELECTRICIAN = 'control_panel_electrician';
    case AUTO_ELECTRICIAN = 'auto_electrician';
    case SHIP_ELECTRICIAN = 'ship_electrician';
    case AIRCRAFT_ELECTRICIAN = 'aircraft_electrician';
    case ELECTRICAL_MECHANIC = 'electrical_mechanic';
    case ELECTRICAL_EQUIPMENT_MECHANIC = 'electrical_equipment_mechanic';
    case ELECTRICAL_POWERLINE_INSTALLER = 'electrical_powerline_installer';
    case ELECTRONICS_MECHANIC = 'electronics_mechanic';
    case ELECTRONIC_EQUIPMENT_MECHANIC = 'electronic_equipment_mechanic';
    case AVIONICS_TECHNICIAN = 'avionics_technician';
    case TELECOMMUNICATION_LINE_INSTALLER = 'telecommunication_line_installer';
    case TELECOMMUNICATIONS_EQUIPMENT_REPAIRER = 'telecommunications_equipment_repairer';
    case TELECOMMUNICATION_TECHNICIAN = 'telecommunication_technician';

    // Food Processing
    case SLAUGHTERER = 'slaughterer';
    case BUTCHER = 'butcher';
    case FISH_FILLETER = 'fish_filleter';
    case FISHMONGER = 'fishmonger';
    case FISH_PROCESSING_WORKER = 'fish_processing_worker';
    case BAKER = 'baker';
    case DOUGH_KNEADER = 'dough_kneader';
    case BREAD_AND_PASTRY_WORKER = 'bread_and_pastry_worker';
    case BISCUIT_MAKER = 'biscuit_maker';
    case PASTRY_MAKER = 'pastry_maker';
    case CONFECTIONER = 'confectioner';
    case CONFECTIONER_SUPERVISOR = 'confectioner_supervisor';
    case DAIRY_PRODUCTS_MAKER = 'dairy_products_maker';
    case FRUIT_AND_VEGETABLE_PRESERVER = 'fruit_and_vegetable_preserver';
    case PRODUCT_QUALITY_CONTROLLER = 'product_quality_controller';
    case TOBACCO_PRODUCTS_MAKER = 'tobacco_products_maker';
    case WOOD_TREATER = 'wood_treater';
    case CANE_FURNITURE_MAKER = 'cane_furniture_maker';
    case WOOD_TURNER = 'wood_turner';

    // Textile & Clothing
    case TAILOR = 'tailor';
    case CURTAIN_TAILOR = 'curtain_tailor';
    case TENT_MAKER = 'tent_maker';
    case DRESSMAKER = 'dressmaker';
    case GARMENT_AND_PATTERN_CUTTER = 'garment_and_pattern_cutter';
    case EMBROIDER = 'embroider';
    case EMBROIDERING_MACHINE_OPERATOR = 'embroidering_machine_operator';
    case SEAMSTRESS = 'seamstress';
    case UPHOLSTERER = 'upholsterer';
    case FURNITURE_UPHOLSTER = 'furniture_upholster';
    case VEHICLE_UPHOLSTER = 'vehicle_upholster';
    case MATTRESS_UPHOLSTER = 'mattress_upholster';
    case TANNER = 'tanner';
    case SHOEMAKER = 'shoemaker';
    case SADDLER = 'saddler';

    // Specialized Work
    case UNDERWATER_DIVER = 'underwater_diver';
    case BLASTER = 'blaster';
    case EXPLOSIVE_TECHNICIAN = 'explosive_technician';
    case PESTICIDES_CONTROLLER = 'pesticides_controller';
    case ARTIFICIAL_FLOWER_MAKER = 'artificial_flower_maker';
    case MINER = 'miner';
    case STONE_PROCESSING_PLANT_OPERATOR = 'stone_processing_plant_operator';
    case STONE_CRUSHING_MACHINE_OPERATOR = 'stone_crushing_machine_operator';
    case DRILL_OPERATOR = 'drill_operator';
    case DRILLING_AND_BORING_MACHINE_OPERATOR = 'drilling_and_boring_machine_operator';
    case WATER_WELL_DRILLER = 'water_well_driller';
    case STONE_DRILLER = 'stone_driller';
    case DRILLING_SUPERVISOR = 'drilling_supervisor';
    case PIPELINE_PUMP_OPERATOR = 'pipeline_pump_operator';
    case CONCRETE_MACHINE_OPERATOR = 'concrete_machine_operator';
    case CONCRETE_MIXING_OPERATOR = 'concrete_mixing_operator';
    case CONCRETE_PUMP_OPERATOR = 'concrete_pump_operator';
    case CEMENT_COMPRESSOR_OPERATOR = 'cement_compressor_operator';
    case CEMENT_KILN_OPERATOR = 'cement_kiln_operator';
    case STONE_POLISHING_MACHINE_OPERATOR = 'stone_polishing_machine_operator';
    case MARBLE_BURNISH_MACHINE_OPERATOR = 'marble_burnish_machine_operator';
    case METAL_MACHINE_PROCESSING_OPERATOR = 'metal_machine_processing_operator';
    case METAL_PLATES_ROLLER_OPERATOR = 'metal_plates_roller_operator';
    case TIN_CUTTING_MACHINE_OPERATOR = 'tin_cutting_machine_operator';
    case TORSION_MACHINE_OPERATOR = 'torsion_machine_operator';
    case METAL_PLATING_OPERATOR = 'metal_plating_operator';
    case CHEMICAL_PRODUCTS_MACHINE_OPERATOR = 'chemical_products_machine_operator';
    case COSMETIC_MANUFACTURING_OPERATOR = 'cosmetic_manufacturing_operator';
    case PHARMACEUTICAL_MACHINE_OPERATOR = 'pharmaceutical_machine_operator';
    case PHOTOGRAPHIC_PRODUCT_MACHINE_OPERATOR = 'photographic_product_machine_operator';
    case RUBBER_PRODUCTS_MACHINE_OPERATOR = 'rubber_products_machine_operator';
    case PLASTIC_PRODUCTS_MACHINE_OPERATOR = 'plastic_products_machine_operator';
    case PLASTIC_INJECTION_MACHINE_OPERATOR = 'plastic_injection_machine_operator';
    case PLASTIC_MOULDING_PRESS_OPERATOR = 'plastic_moulding_press_operator';
    case PLASTIC_EXTRUDER_OPERATOR = 'plastic_extruder_operator';
    case PLASTIC_CUTTING_MACHINE_OPERATOR = 'plastic_cutting_machine_operator';
    case SYNTHETIC_FIBRE_MACHINE_OPERATOR = 'synthetic_fibre_machine_operator';
    case FIBREGLASS_MACHINE_OPERATOR = 'fibreglass_machine_operator';
    case PAPER_PRODUCTS_MACHINE_OPERATOR = 'paper_products_machine_operator';
    case PAPER_CUTTER_MACHINE_OPERATOR = 'paper_cutter_machine_operator';
    case FOLDING_MACHINE_OPERATOR = 'folding_machine_operator';
    case FIBRE_MACHINE_OPERATOR = 'fibre_machine_operator';
    case KNITTING_MACHINE_OPERATOR = 'knitting_machine_operator';
    case LOOM_MACHINE_OPERATOR = 'loom_machine_operator';
    case SEWING_MACHINE_OPERATOR = 'sewing_machine_operator';
    case YARN_DYEING_MACHINE_OPERATOR = 'yarn_dyeing_machine_operator';
    case COLOUR_PRESS_OPERATOR = 'colour_press_operator';
    case LEATHER_PREPARING_MACHINE_OPERATOR = 'leather_preparing_machine_operator';
    case SHOEMAKING_MACHINE_OPERATOR = 'shoemaking_machine_operator';
    case BAG_MACHINE_OPERATOR = 'bag_machine_operator';
    case STEAM_PRESS_MACHINE_OPERATOR = 'steam_press_machine_operator';
    case LAUNDRY_MACHINE_OPERATOR = 'laundry_machine_operator';
    case TEXTILE_MACHINE_OPERATOR = 'textile_machine_operator';
    case FOOD_PRODUCTS_MACHINE_OPERATOR = 'food_products_machine_operator';
    case PAPER_PULP_MACHINE_OPERATOR = 'paper_pulp_machine_operator';
    case PAPER_MIXING_OPERATOR = 'paper_mixing_operator';
    case WOOD_PROCESSING_PLANT_OPERATOR = 'wood_processing_plant_operator';
    case LAMINATED_WOOD_MANUFACTURING_OPERATOR = 'laminated_wood_manufacturing_operator';
    case WOOD_SEWING_MACHINE_OPERATOR = 'wood_sewing_machine_operator';
    case WOOD_SMOOTHING_MACHINE_OPERATOR = 'wood_smoothing_machine_operator';
    case GLASS_AND_CERAMIC_PLANT_OPERATOR = 'glass_and_ceramic_plant_operator';
    case GLASS_CUTTER_OPERATOR = 'glass_cutter_operator';
    case GLASS_GRINDER_OPERATOR = 'glass_grinder_operator';
    case BRICK_KILN_OPERATOR = 'brick_kiln_operator';
    case BOILER_OPERATOR = 'boiler_operator';
    case PACKAGING_MACHINE_OPERATOR = 'packaging_machine_operator';
    case CABLE_AND_ROPE_SPLICING_MACHINE_OPERATOR = 'cable_and_rope_splicing_machine_operator';

    // Assembly Work
    case MACHINE_ASSEMBLER = 'machine_assembler';
    case HOUSEHOLD_APPLIANCE_ASSEMBLER = 'household_appliance_assembler';
    case MILLING_MACHINE_ASSEMBLER = 'milling_machine_assembler';
    case LAND_SURVEYING_EQUIPMENT_ASSEMBLER = 'land_surveying_equipment_assembler';
    case PRINTING_PRESS_ASSEMBLER = 'printing_press_assembler';
    case VEHICLE_ASSEMBLER = 'vehicle_assembler';
    case ELECTRICAL_EQUIPMENT_ASSEMBLER = 'electrical_equipment_assembler';
    case TRANSFORMER_ASSEMBLER = 'transformer_assembler';
    case ELECTRICAL_SWITCH_ASSEMBLER = 'electrical_switch_assembler';
    case POWER_DISTRIBUTION_BOARD_ASSEMBLER = 'power_distribution_board_assembler';
    case CIRCUIT_BREAKER_ASSEMBLER = 'circuit_breaker_assembler';
    case ELECTRONIC_EQUIPMENT_ASSEMBLER = 'electronic_equipment_assembler';
    case TELEPHONE_ASSEMBLER = 'telephone_assembler';
    case COMPUTER_ASSEMBLER = 'computer_assembler';
    case SURVEILLANCE_EQUIPMENT_ASSEMBLER = 'surveillance_equipment_assembler';
    case BICYCLE_ASSEMBLER = 'bicycle_assembler';

    // Transportation
    case TRAIN_DRIVER = 'train_driver';
    case SIGNAL_OPERATOR = 'signal_operator';
    case MOTORCYCLIST = 'motorcyclist';
    case TAXI_DRIVER = 'taxi_driver';
    case LIGHT_VEHICLE_DRIVER = 'light_vehicle_driver';
    case ALL_VEHICLES_DRIVER = 'all_vehicles_driver';
    case PRIVATE_DRIVER = 'private_driver';
    case BUS_DRIVER = 'bus_driver';
    case BUS_SUPERVISOR = 'bus_supervisor';
    case HEAVY_TRUCK_DRIVER = 'heavy_truck_driver';
    case GARBAGE_TRUCK_DRIVER = 'garbage_truck_driver';
    case AIRCRAFT_FUELLING_OPERATOR = 'aircraft_fuelling_operator';
    case FARM_VEHICLE_DRIVER = 'farm_vehicle_driver';
    case TRACTOR_DRIVER = 'tractor_driver';
    case HARVESTING_MACHINE_DRIVER = 'harvesting_machine_driver';
    case BULLDOZER_DRIVER = 'bulldozer_driver';
    case ASPHALT_SPREADER_DRIVER = 'asphalt_spreader_driver';
    case TRENCH_DIGGER_OPERATOR = 'trench_digger_operator';
    case STEAM_ROLLER_DRIVER = 'steam_roller_driver';
    case SHOVEL_OPERATION_DRIVER = 'shovel_operation_driver';
    case DREDGER_DRIVER = 'dredger_driver';
    case CRANE_OPERATOR = 'crane_operator';
    case CANTILEVER_CRANE_OPERATOR = 'cantilever_crane_operator';
    case FORKLIFT_DRIVER = 'forklift_driver';
    case SEAMAN = 'seaman';
    case SAILOR = 'sailor';

    // Cleaning & Maintenance
    case HOUSEMAID = 'housemaid';
    case DOMESTIC_WORKER = 'domestic_worker';
    case CLEANER = 'cleaner';
    case HOSPITAL_CLEANER = 'hospital_cleaner';
    case HOTEL_CLEANER = 'hotel_cleaner';
    case OFFICE_CLEANER = 'office_cleaner';
    case LAUNDERER = 'launderer';
    case HAND_PRESSER = 'hand_presser';
    case VEHICLE_CLEANER = 'vehicle_cleaner';
    case WINDOW_CLEANER = 'window_cleaner';
    case TILE_POLISHER = 'tile_polisher';
    case SEWERAGE_CLEANER = 'sewerage_cleaner';

    // General Labor
    case AGRICULTURE_WORKER = 'agriculture_worker';
    case LIVESTOCK_FARM_WORKER = 'livestock_farm_worker';
    case FARM_WORKER = 'farm_worker';
    case GARDEN_WORKER = 'garden_worker';
    case FORESTRY_WORKER = 'forestry_worker';
    case FISHERY_WORKER = 'fishery_worker';
    case MINING_LABOURER = 'mining_labourer';
    case CIVIL_ENGINEER_LABOURER = 'civil_engineer_labourer';
    case METAL_STRUCTURE_ASSISTANT = 'metal_structure_assistant';
    case ROAD_MAINTENANCE_LABOURER = 'road_maintenance_labourer';
    case ROAD_SIGN_INSTALLER = 'road_sign_installer';
    case TRAFFIC_CONTROL_ASSISTANT = 'traffic_control_assistant';
    case ASPHALT_MIXER = 'asphalt_mixer';
    case CRANE_OPERATOR_ASSISTANT = 'crane_operator_assistant';
    case BRICKLAYER_ASSISTANT = 'bricklayer_assistant';
    case CEMENT_MIXER = 'cement_mixer';
    case BUILDING_LABOURER = 'building_labourer';
    case TENT_INSTALLATION_WORKER = 'tent_installation_worker';
    case CARPENTER_ASSISTANT = 'carpenter_assistant';
    case REINFORCING_FITTER_ASSISTANT = 'reinforcing_fitter_assistant';
    case DEMOLITION_LABOURER = 'demolition_labourer';
    case ELECTRICIAN_ASSISTANT = 'electrician_assistant';
    case ELEVATOR_ELECTRICIAN_ASSISTANT = 'elevator_electrician_assistant';
    case POWERPLANT_ELECTRICIAN_ASSISTANT = 'powerplant_electrician_assistant';
    case SHIP_ELECTRICIAN_ASSISTANT = 'ship_electrician_assistant';
    case ELECTRICAL_NETWORK_ASSISTANT = 'electrical_network_assistant';
    case PLUMBER_ASSISTANT = 'plumber_assistant';
    case CENTRAL_HEATING_ASSISTANT = 'central_heating_assistant';
    case PAINTER_ASSISTANT = 'painter_assistant';
    case BUILDING_PAINTER_ASSISTANT = 'building_painter_assistant';
    case VEHICLE_PAINTER_ASSISTANT = 'vehicle_painter_assistant';
    case METAL_PAINTER_ASSISTANT = 'metal_painter_assistant';
    case WOOD_PAINTER_ASSISTANT = 'wood_painter_assistant';
    case TILE_LAYER_ASSISTANT = 'tile_layer_assistant';
    case PACKER = 'packer';
    case VEGETABLE_AND_FRUIT_PACKER = 'vegetable_and_fruit_packer';
    case FACTORY_WORKER = 'factory_worker';
    case MOULDING_MAKER_ASSISTANT = 'moulding_maker_assistant';
    case FURNACE_ASSISTANT = 'furnace_assistant';
    case TURNER_ASSISTANT = 'turner_assistant';
    case SHEET_METAL_WORKER_ASSISTANT = 'sheet_metal_worker_assistant';
    case MILLING_MACHINE_ASSISTANT = 'milling_machine_assistant';
    case FREIGHT_HANDLER = 'freight_handler';
    case STEVEDORE = 'stevedore';
    case STOCK_FILLER = 'stock_filler';

    // Food Service
    case ARABIC_COFFEE_MAKER = 'arabic_coffee_maker';
    case FAST_FOOD_MAKER = 'fast_food_maker';
    case GRILLED_MEAT_MAKER = 'grilled_meat_maker';
    case GRILLED_FISH_MAKER = 'grilled_fish_maker';
    case GRILLED_CHICKEN_MAKER = 'grilled_chicken_maker';
    case SHAWARMA_MAKER = 'shawarma_maker';
    case FALAFEL_MAKER = 'falafel_maker';
    case SANDWICH_MAKER = 'sandwich_maker';
    case BEVERAGE_MAKER = 'beverage_maker';
    case JUICE_MAKER = 'juice_maker';
    case KITCHEN_HELPER = 'kitchen_helper';
    case FRUIT_AND_VEGETABLE_PREPARER = 'fruit_and_vegetable_preparer';
    case DISH_WASHER = 'dish_washer';
    case RESTAURANT_WORKER = 'restaurant_worker';
    case SHOE_POLISHER = 'shoe_polisher';
    case STREET_VENDOR = 'street_vendor';
    case REFUSE_COLLECTOR = 'refuse_collector';
    case SCRAP_MERCHANT = 'scrap_merchant';
    case STREET_SWEEPER = 'street_sweeper';
    case PORTER = 'porter';
    case MESSENGER = 'messenger';
    case METER_READER = 'meter_reader';
    case TICKET_COLLECTOR = 'ticket_collector';
    case AIR_CONDITIONING_ASSISTANT = 'air_conditioning_assistant';
    case CENTRAL_COOLING_MECHANIC_ASSISTANT = 'central_cooling_mechanic_assistant';
    case VEHICLES_MECHANIC_ASSISTANT = 'vehicles_mechanic_assistant';
    case HEAVY_VEHICLE_MECHANIC_ASSISTANT = 'heavy_vehicle_mechanic_assistant';
    case CAR_ELECTRICIAN_ASSISTANT = 'car_electrician_assistant';
    case WELDER_ASSISTANT = 'welder_assistant';
    case MECHANIC_ASSISTANT = 'mechanic_assistant';
    case MAINTENANCE_MECHANIC_ASSISTANT = 'maintenance_mechanic_assistant';
    case HYDRAULIC_MECHANIC_ASSISTANT = 'hydraulic_mechanic_assistant';
    case TELECOMMUNICATION_ASSISTANT = 'telecommunication_assistant';
    case NETWORK_CABLE_INSTALLER = 'network_cable_installer';
    case UPHOLSTERER_ASSISTANT = 'upholsterer_assistant';
    case ELEVATOR_OPERATOR = 'elevator_operator';

    /**
     * Get all unskilled worker values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the unskilled worker.
     */
    public function getDisplayName(): string
    {
        return str_replace('_', ' ', ucwords($this->value, '_'));
    }

    /**
     * Get the description for the unskilled worker.
     */
    public function getDescription(): string
    {
        return "Unskilled worker position: " . $this->getDisplayName();
    }

    /**
     * Get all available unskilled workers with their details.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $worker) => [
                'value' => $worker->value,
                'label' => $worker->getDisplayName(),
                'description' => $worker->getDescription(),
            ],
            self::cases()
        );
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
