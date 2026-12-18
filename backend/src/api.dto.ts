import { Transform, Type } from 'class-transformer';
import { ArrayMaxSize, ArrayMinSize, IsArray, IsDateString, IsEmail, IsIn, IsInt, IsNotEmpty, IsNumber, IsOptional, IsString, Max, MaxLength, Min, MinLength, ValidateNested } from 'class-validator';

export class RegisterDto {
  @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsString() @IsNotEmpty() @MaxLength(120) name!: string;
  @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsEmail() @MaxLength(190) email!: string;
  @IsString() @MinLength(10) @MaxLength(200) password!: string;
}
export class LoginDto { @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsEmail() @MaxLength(190) email!: string; @IsString() @IsNotEmpty() password!: string; }
export class CategoryDto {
  @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsString() @IsNotEmpty() @MaxLength(120) name!: string;
  @IsOptional() @IsString() @MaxLength(10000) description?: string | null;
}
export class ProductDto {
  @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsString() @IsNotEmpty() @MaxLength(160) name!: string;
  @IsOptional() @IsString() @MaxLength(80) sku?: string | null;
  @IsOptional() @IsString() @MaxLength(5000) description?: string | null;
  @IsOptional() @Type(() => Number) @IsNumber({ maxDecimalPlaces: 2 }) @Min(0) @Max(9999999999.99) cost_price?: number;
  @IsOptional() @Type(() => Number) @IsNumber({ maxDecimalPlaces: 2 }) @Min(0.01) @Max(9999999999.99) selling_price?: number;
  @IsOptional() @Type(() => Number) @IsInt() @Min(0) @Max(2147483647) quantity?: number;
  @IsOptional() @Type(() => Number) @IsInt() @Min(0) @Max(2147483647) low_stock_threshold?: number;
  @IsOptional() @Transform(({ value }) => value == null || value === '' ? null : Number(value)) @IsInt() @Min(1) category_id?: number | null;
}
export class ProductPatchDto {
  @IsOptional() @IsString() @IsNotEmpty() @MaxLength(160) name?: string;
  @IsOptional() @IsString() @MaxLength(80) sku?: string | null;
  @IsOptional() @IsString() @MaxLength(5000) description?: string | null;
  @IsOptional() @Type(() => Number) @IsNumber({ maxDecimalPlaces: 2 }) @Min(0) @Max(9999999999.99) cost_price?: number;
  @IsOptional() @Type(() => Number) @IsNumber({ maxDecimalPlaces: 2 }) @Min(0.01) @Max(9999999999.99) selling_price?: number;
  @IsOptional() @Type(() => Number) @IsInt() @Min(0) @Max(2147483647) quantity?: number;
  @IsOptional() @Type(() => Number) @IsInt() @Min(0) @Max(2147483647) low_stock_threshold?: number;
  @IsOptional() @Transform(({ value }) => value == null || value === '' ? null : Number(value)) @IsInt() @Min(1) category_id?: number | null;
}
export class SaleLineDto { @Type(() => Number) @IsInt() @Min(1) product_id!: number; @Type(() => Number) @IsInt() @Min(1) @Max(1000000) quantity!: number; }
export class SaleDto {
  @IsIn(['cash', 'mobile_money']) payment_method!: 'cash' | 'mobile_money';
  @IsArray() @ArrayMinSize(1) @ArrayMaxSize(100) @ValidateNested({ each: true }) @Type(() => SaleLineDto) items!: SaleLineDto[];
}
export class ExpenseDto {
  @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsString() @IsNotEmpty() @MaxLength(240) description!: string;
  @Transform(({ value }) => typeof value === 'string' ? value.trim() : value) @IsString() @IsNotEmpty() @MaxLength(100) category!: string;
  @Type(() => Number) @IsNumber({ maxDecimalPlaces: 2 }) @Min(0.01) @Max(9999999999.99) amount!: number;
  @IsOptional() @IsDateString() spent_at?: string;
}
export class ExpensePatchDto {
  @IsOptional() @IsString() @IsNotEmpty() @MaxLength(240) description?: string;
  @IsOptional() @IsString() @IsNotEmpty() @MaxLength(100) category?: string;
  @IsOptional() @Type(() => Number) @IsNumber({ maxDecimalPlaces: 2 }) @Min(0.01) @Max(9999999999.99) amount?: number;
  @IsOptional() @IsDateString() spent_at?: string;
}
export class StockAdjustmentDto {
  @Type(() => Number) @IsInt() @Min(1) product_id!: number;
  @Type(() => Number) @IsInt() @Min(-1000000) @Max(1000000) quantity_delta!: number;
  @IsString() @IsNotEmpty() @MaxLength(240) reason!: string;
}
