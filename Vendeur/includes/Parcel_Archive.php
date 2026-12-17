<?php

function sellerCanArchiveParcels(): bool
{
    return valimexCanRoute('seller', 'List_Colis') && valimexCanRoute('seller', 'operations/Modifier/Parcel_Archive', 'POST');
}
