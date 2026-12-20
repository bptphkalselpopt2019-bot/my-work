import commodities from '@/routes/commodities';
import pesticides from '@/routes/pesticides';
import activeIngredients from '@/routes/active-ingredients';
import categories from '@/routes/categories';
import optTargets from '@/routes/opt-targets';
import regions from '@/routes/regions';
import reference from '@/routes/reference';

/** Endpoint master data/konfigurasi. */
export const masterEndpoints = {
    commodities: {
        list: commodities.index,
        show: commodities.show,
        create: commodities.create,
        store: commodities.store,
        edit: commodities.edit,
        update: commodities.update,
        destroy: commodities.destroy,
        import: commodities.import,
        template: commodities.importTemplate,
        export: commodities.export,
        photo: commodities.photo,
    },
    pesticides: {
        list: pesticides.index,
        show: pesticides.show,
        create: pesticides.create,
        store: pesticides.store,
        edit: pesticides.edit,
        update: pesticides.update,
        destroy: pesticides.destroy,
        export: pesticides.export,
        print: pesticides.print,
        photo: pesticides.photo,
    },
    activeIngredients: {
        list: activeIngredients.index,
        store: activeIngredients.store,
        update: activeIngredients.update,
        destroy: activeIngredients.destroy,
        export: activeIngredients.export,
    },
    categories: {
        list: categories.index,
        store: categories.store,
        update: categories.update,
        destroy: categories.destroy,
    },
    optTargets: {
        list: optTargets.index,
        show: optTargets.show,
        create: optTargets.create,
        store: optTargets.store,
        edit: optTargets.edit,
        update: optTargets.update,
        destroy: optTargets.destroy,
        import: optTargets.import,
        export: optTargets.export,
    },
    regions: {
        list: regions.index,
        store: regions.store,
        update: regions.update,
        destroy: regions.destroy,
        import: regions.import,
        export: regions.export,
    },
    reference: {
        list: reference.index,
    },
} as const;
