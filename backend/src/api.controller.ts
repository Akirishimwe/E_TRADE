import { BadRequestException, Body, Controller, Delete, Get, HttpCode, Param, ParseIntPipe, Patch, Post, Put, Query, Req } from '@nestjs/common';
import { ApiBearerAuth, ApiOperation, ApiTags } from '@nestjs/swagger';
import { Request } from 'express';
import { ApiService } from './api.service.js';
import { CategoryDto, ExpenseDto, ExpensePatchDto, LoginDto, ProductDto, ProductPatchDto, RegisterDto, SaleDto, StockAdjustmentDto } from './api.dto.js';
import { Public } from './common/public.decorator.js';

type AuthRequest = Request & { user: { id: bigint; name: string; email: string }; tokenHash: string };
const limitValue = (value?: string) => {
  if (value === undefined) return 100;
  if (!/^\d+$/.test(value)) return 0;
  return Math.max(1, Math.min(200, Number(value)));
};

@Controller()
export class ApiController {
  constructor(private readonly api: ApiService) {}

  @ApiTags('Authentication') @Public() @Post('auth/register') @ApiOperation({ summary: 'Register a shop owner' }) register(@Body() dto: RegisterDto) { return this.api.register(dto); }
  @ApiTags('Authentication') @Public() @Post('auth/login') @ApiOperation({ summary: 'Sign in and receive a bearer token' }) login(@Body() dto: LoginDto) { return this.api.login(dto); }
  @ApiTags('Authentication') @ApiBearerAuth() @Get('auth/me') me(@Req() req: AuthRequest) { return this.api.me(req.user); }
  @ApiTags('Authentication') @ApiBearerAuth() @Post('auth/logout') logout(@Req() req: AuthRequest) { return this.api.logout(req.tokenHash); }

  @ApiTags('Categories') @ApiBearerAuth() @Get('categories') categories(@Req() req: AuthRequest, @Query('search') search = '') { if (search.length > 120) throw new BadRequestException('Query parameter search must be at most 120 characters.'); return this.api.categories(req.user, search.trim()); }
  @ApiTags('Categories') @ApiBearerAuth() @Post('categories') createCategory(@Req() req: AuthRequest, @Body() dto: CategoryDto) { return this.api.createCategory(req.user, dto); }
  @ApiTags('Categories') @ApiBearerAuth() @Get('categories/:id') category(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.categoryDetail(req.user, id); }
  @ApiTags('Categories') @ApiBearerAuth() @Put('categories/:id') updateCategory(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number, @Body() dto: CategoryDto) { return this.api.updateCategory(req.user, id, dto); }
  @ApiTags('Categories') @ApiBearerAuth() @Delete('categories/:id') @HttpCode(204) deleteCategory(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.deleteCategory(req.user, id); }

  @ApiTags('Products') @ApiBearerAuth() @Get('products') products(@Req() req: AuthRequest, @Query('search') search = '', @Query('category_id') category_id?: string, @Query('limit') limit?: string) {
    if (search.length > 160) throw new BadRequestException('Query parameter search must be at most 160 characters.');
    if (category_id !== undefined && category_id !== 'none' && !/^[1-9]\d*$/.test(category_id)) throw new BadRequestException('category_id must be a positive integer or none.');
    const n = limitValue(limit); if (!n) throw new BadRequestException('Query parameter limit must be an integer from 1 to 200.');
    return this.api.products(req.user, { search: search.trim(), category_id, limit: n });
  }
  @ApiTags('Products') @ApiBearerAuth() @Post('products') createProduct(@Req() req: AuthRequest, @Body() dto: ProductDto) { return this.api.createProduct(req.user, dto); }
  @ApiTags('Products') @ApiBearerAuth() @Get('products/:id') product(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.productDetail(req.user, id); }
  @ApiTags('Products') @ApiBearerAuth() @Patch('products/:id') updateProduct(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number, @Body() dto: ProductPatchDto) { return this.api.updateProduct(req.user, id, dto); }
  @ApiTags('Products') @ApiBearerAuth() @Delete('products/:id') @HttpCode(204) deactivateProduct(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.deactivateProduct(req.user, id); }

  @ApiTags('Sales') @ApiBearerAuth() @Get('sales') sales(@Req() req: AuthRequest, @Query('limit') limit?: string) { const n = limitValue(limit); if (!n) throw new BadRequestException('Query parameter limit must be an integer from 1 to 200.'); return this.api.sales(req.user, n); }
  @ApiTags('Sales') @ApiBearerAuth() @Post('sales') createSale(@Req() req: AuthRequest, @Body() dto: SaleDto) { return this.api.createSale(req.user, dto); }
  @ApiTags('Sales') @ApiBearerAuth() @Get('sales/:id') sale(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.sale(req.user, id); }

  @ApiTags('Expenses') @ApiBearerAuth() @Get('expenses') expenses(@Req() req: AuthRequest, @Query('limit') limit?: string) { const n = limitValue(limit); if (!n) throw new BadRequestException('Query parameter limit must be an integer from 1 to 200.'); return this.api.expenses(req.user, n); }
  @ApiTags('Expenses') @ApiBearerAuth() @Post('expenses') createExpense(@Req() req: AuthRequest, @Body() dto: ExpenseDto) { return this.api.createExpense(req.user, dto); }
  @ApiTags('Expenses') @ApiBearerAuth() @Get('expenses/:id') expense(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.expenseDetail(req.user, id); }
  @ApiTags('Expenses') @ApiBearerAuth() @Patch('expenses/:id') updateExpense(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number, @Body() dto: ExpensePatchDto) { return this.api.updateExpense(req.user, id, dto); }
  @ApiTags('Expenses') @ApiBearerAuth() @Delete('expenses/:id') @HttpCode(204) deleteExpense(@Req() req: AuthRequest, @Param('id', ParseIntPipe) id: number) { return this.api.deleteExpense(req.user, id); }

  @ApiTags('Inventory') @ApiBearerAuth() @Post('stock-adjustments') adjustStock(@Req() req: AuthRequest, @Body() dto: StockAdjustmentDto) { return this.api.adjustStock(req.user, dto); }
  @ApiTags('Inventory') @ApiBearerAuth() @Get('stock-movements') movements(@Req() req: AuthRequest, @Query('limit') limit?: string) { const n = limitValue(limit); if (!n) throw new BadRequestException('Query parameter limit must be an integer from 1 to 200.'); return this.api.movements(req.user, n); }
  @ApiTags('Reports') @ApiBearerAuth() @Get('reports/summary') report(@Req() req: AuthRequest, @Query('from') from?: string, @Query('to') to?: string) {
    const day = new Date().toISOString().slice(0, 10); const start = from ?? `${day.slice(0, 8)}01`; const end = to ?? day;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(start) || !/^\d{4}-\d{2}-\d{2}$/.test(end) || Number.isNaN(Date.parse(`${start}T00:00:00Z`)) || Number.isNaN(Date.parse(`${end}T00:00:00Z`))) throw new BadRequestException('from and to must use YYYY-MM-DD format.');
    return this.api.report(req.user, start, end);
  }
}
